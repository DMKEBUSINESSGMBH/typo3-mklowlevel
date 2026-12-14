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

use DMK\Mklowlevel\Command\TaskFreezeDetectionCommand;
use DMK\Mklowlevel\Console\ExceptionChainRenderer;
use DMK\Mklowlevel\Scheduler\Dto\RunningTask;
use DMK\Mklowlevel\Scheduler\Service\FreezeDetectionService;
use DMK\Mklowlevel\Tests\Unit\Fixture\DetectionTrace;
use DMK\Mklowlevel\Tests\Unit\Fixture\FixedClock;
use DMK\Mklowlevel\Tests\Unit\Fixture\RecordingNotificationSender;
use DMK\Mklowlevel\Tests\Unit\Fixture\RecordingTaskFreezeDetectionStore;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Exception\ExceptionInterface;
use Symfony\Component\Console\Tester\CommandTester;

final class TaskFreezeDetectionCommandTest extends TestCase
{
    private DetectionTrace $trace;

    private RecordingTaskFreezeDetectionStore $store;

    private RecordingNotificationSender $sender;

    protected function setUp(): void
    {
        $this->trace = new DetectionTrace();
        $this->store = new RecordingTaskFreezeDetectionStore($this->trace);
        $this->sender = new RecordingNotificationSender($this->trace);
    }

    #[Test]
    public function definitionPreservesRequiredReceiverAndDefault(): void
    {
        $command = $this->createCommand();

        $this->assertSame('mklowlevel:taskFreezeDetection', $command->getName());
        $this->assertTrue($command->getDefinition()->getArgument('receiver')->isRequired());
        $this->assertSame('3600', $command->getDefinition()->getOption('rememberAfter')->getDefault());
        $this->assertSame('90', $command->getDefinition()->getOption('threshold')->getDefault());
        $this->assertTrue($command->getDefinition()->getOption('threshold')->isValueRequired());
        $this->assertTrue($command->getDefinition()->getOption('rememberAfter')->isValueRequired());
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
        yield 'negative interval' => [['receiver' => 'dev@example.org', '--rememberAfter' => '-1']];
        yield 'fractional interval' => [['receiver' => 'dev@example.org', '--rememberAfter' => '1.5']];
        yield 'nonnumeric interval' => [['receiver' => 'dev@example.org', '--rememberAfter' => 'none']];
        yield 'empty interval' => [['receiver' => 'dev@example.org', '--rememberAfter' => '']];
        yield 'missing value' => [['receiver' => 'dev@example.org', '--rememberAfter' => null]];
        yield 'overflow' => [['receiver' => 'dev@example.org', '--rememberAfter' => PHP_INT_MAX.'0']];
        yield 'small threshold' => [['receiver' => 'dev@example.org', '--threshold' => '9']];
        yield 'negative threshold' => [['receiver' => 'dev@example.org', '--threshold' => '-1']];
        yield 'fractional threshold' => [['receiver' => 'dev@example.org', '--threshold' => '10.5']];
        yield 'nonnumeric threshold' => [['receiver' => 'dev@example.org', '--threshold' => 'none']];
        yield 'empty threshold' => [['receiver' => 'dev@example.org', '--threshold' => '']];
        yield 'missing threshold value' => [['receiver' => 'dev@example.org', '--threshold' => null]];
        yield 'overflow threshold' => [['receiver' => 'dev@example.org', '--threshold' => PHP_INT_MAX.'0']];
    }

    /** @param array<string, string> $options */
    #[Test]
    #[DataProvider('intervalProvider')]
    public function validIntervalsReportZeroFindings(array $options, int $cutoff, int $selectionCutoff): void
    {
        $tester = new CommandTester($this->createCommand());

        $this->assertSame(0, $tester->execute(['receiver' => 'dev@example.org', ...$options]));
        $this->assertSame("Detected frozen tasks: 0\n", $tester->getDisplay());
        $this->assertSame($cutoff, $this->store->getCutoff());
        $this->assertSame($selectionCutoff, $this->store->getSelectionCutoff());
    }

    /** @return iterable<string, array{array<string, string>, int, int}> */
    public static function intervalProvider(): iterable
    {
        yield 'default' => [[], 1699996400, 1699999910];
        yield 'explicit' => [['--rememberAfter' => '7200', '--threshold' => '300'], 1699992800, 1699999700];
        yield 'zero' => [['--rememberAfter' => '0', '--threshold' => '10'], 1700000000, 1699999990];
    }

    #[Test]
    public function findingsAreReportedAsSuccess(): void
    {
        $this->store = new RecordingTaskFreezeDetectionStore($this->trace, [new RunningTask(7, 'task', 1699999909)]);
        $tester = new CommandTester($this->createCommand());

        $this->assertSame(0, $tester->execute(['receiver' => 'dev@example.org']));
        $this->assertSame("Detected frozen tasks: 1\n", $tester->getDisplay());
        $this->assertSame([7], $this->store->getMarkedUids());
        $this->assertSame('dev@example.org', $this->sender->getReceiver());
    }

    #[Test]
    public function explicitInputControlsSelectionAndNotification(): void
    {
        $this->store = new RecordingTaskFreezeDetectionStore($this->trace, [new RunningTask(7, 'task', 1699999909)]);
        $tester = new CommandTester($this->createCommand());

        $tester->execute(['receiver' => 'alerts@example.org', '--threshold' => '10', '--rememberAfter' => '0']);

        $this->assertSame(1700000000, $this->store->getCutoff());
        $this->assertSame(1699999990, $this->store->getSelectionCutoff());
        $this->assertSame('alerts@example.org', $this->sender->getReceiver());
        $this->assertSame(10, $this->sender->getThreshold());
    }

    private function createCommand(): TaskFreezeDetectionCommand
    {
        return new TaskFreezeDetectionCommand(new FreezeDetectionService(
            $this->store,
            $this->sender,
            new FixedClock(new \DateTimeImmutable('@1700000000')),
        ), new NullLogger(), new ExceptionChainRenderer());
    }
}
