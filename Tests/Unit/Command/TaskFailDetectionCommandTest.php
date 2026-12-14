<?php

declare(strict_types=1);

/*
 * Copyright notice
 *
 * (c) DMK E-BUSINESS GmbH <dev@dmk-ebusiness.de>
 * All rights reserved
 *
 * This file is part of the "mklowlevel" Extension for TYPO3 CMS.
 *
 * This script is part of the TYPO3 project. The TYPO3 project is
 * free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * GNU Lesser General Public License can be found at
 * www.gnu.org/licenses/lgpl.html
 *
 * This script is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * This copyright notice MUST APPEAR in all copies of the script!
 */

namespace DMK\Mklowlevel\Tests\Unit\Command;

use DMK\Mklowlevel\Command\TaskFailDetectionCommand;
use DMK\Mklowlevel\Console\ExceptionChainRenderer;
use DMK\Mklowlevel\Scheduler\Dto\FailedTask;
use DMK\Mklowlevel\Scheduler\Service\FailureDetectionService;
use DMK\Mklowlevel\Tests\Unit\Fixture\DetectionTrace;
use DMK\Mklowlevel\Tests\Unit\Fixture\FixedClock;
use DMK\Mklowlevel\Tests\Unit\Fixture\RecordingNotificationSender;
use DMK\Mklowlevel\Tests\Unit\Fixture\RecordingTaskFailureDetectionStore;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Exception\ExceptionInterface;
use Symfony\Component\Console\Tester\CommandTester;

final class TaskFailDetectionCommandTest extends TestCase
{
    private DetectionTrace $trace;

    private RecordingTaskFailureDetectionStore $store;

    private RecordingNotificationSender $sender;

    protected function setUp(): void
    {
        $this->trace = new DetectionTrace();
        $this->store = new RecordingTaskFailureDetectionStore($this->trace);
        $this->sender = new RecordingNotificationSender($this->trace);
    }

    #[Test]
    public function definitionPreservesRequiredReceiverAndDefault(): void
    {
        $command = $this->createCommand();

        $this->assertSame('mklowlevel:taskFailDetection', $command->getName());
        $this->assertTrue($command->getDefinition()->getArgument('receiver')->isRequired());
        $this->assertSame('3600', $command->getDefinition()->getOption('remember-after')->getDefault());
        $this->assertTrue($command->getDefinition()->getOption('remember-after')->isValueRequired());
    }

    /** @param array<string, string|null> $arguments */
    #[Test]
    #[DataProvider('invalidInputProvider')]
    public function invalidInputFailsBeforeOutboundCalls(array $arguments): void
    {
        $tester = new CommandTester($this->createCommand());
        try {
            $tester->execute($arguments);
            $this->fail('Invalid input must fail.');
        } catch (ExceptionInterface) {
            $this->assertSame([], $this->trace->getOperations());
        }
    }

    /** @return iterable<string, array{array<string, string|null>}> */
    public static function invalidInputProvider(): iterable
    {
        yield 'missing receiver' => [[]];
        yield 'invalid receiver' => [['receiver' => 'invalid']];
        yield 'several receivers' => [['receiver' => 'a@example.org,b@example.org']];
        yield 'negative interval' => [['receiver' => 'dev@example.org', '--remember-after' => '-1']];
        yield 'fractional interval' => [['receiver' => 'dev@example.org', '--remember-after' => '1.5']];
        yield 'nonnumeric interval' => [['receiver' => 'dev@example.org', '--remember-after' => 'none']];
        yield 'empty interval' => [['receiver' => 'dev@example.org', '--remember-after' => '']];
        yield 'missing value' => [['receiver' => 'dev@example.org', '--remember-after' => null]];
        yield 'overflow' => [['receiver' => 'dev@example.org', '--remember-after' => PHP_INT_MAX.'0']];
    }

    /** @param array<string, string> $options */
    #[Test]
    #[DataProvider('intervalProvider')]
    public function validIntervalsReportZeroFindings(array $options, int $cutoff): void
    {
        $tester = new CommandTester($this->createCommand());

        $this->assertSame(0, $tester->execute(['receiver' => 'dev@example.org', ...$options]));
        $this->assertSame("Detected failed tasks: 0\n", $tester->getDisplay());
        $this->assertSame($cutoff, $this->store->getCutoff());
    }

    /** @return iterable<string, array{array<string, string>, int}> */
    public static function intervalProvider(): iterable
    {
        yield 'default' => [[], 1699996400];
        yield 'explicit' => [['--remember-after' => '7200'], 1699992800];
        yield 'zero' => [['--remember-after' => '0'], 1700000000];
    }

    #[Test]
    public function findingsAreReportedAsSuccess(): void
    {
        $this->store = new RecordingTaskFailureDetectionStore($this->trace, [new FailedTask(7, 'task', 'failed')]);
        $tester = new CommandTester($this->createCommand());

        $this->assertSame(0, $tester->execute(['receiver' => 'dev@example.org']));
        $this->assertSame("Detected failed tasks: 1\n", $tester->getDisplay());
        $this->assertSame([7], $this->store->getMarkedUids());
        $this->assertSame('dev@example.org', $this->sender->getReceiver());
    }

    private function createCommand(): TaskFailDetectionCommand
    {
        return new TaskFailDetectionCommand(new FailureDetectionService(
            $this->store,
            $this->sender,
            new FixedClock(new \DateTimeImmutable('@1700000000')),
        ), new NullLogger(), new ExceptionChainRenderer());
    }
}
