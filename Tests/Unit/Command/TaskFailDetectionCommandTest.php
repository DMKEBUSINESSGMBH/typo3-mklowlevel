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
 * It is proprietary, do not copy this script!
 */

namespace DMK\Mklowlevel\Tests\Unit\Command;

use DMK\Mklowlevel\Command\TaskFailDetectionCommand;
use DMK\Mklowlevel\Tests\Unit\TaskFailDetectionTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\Console\Tester\CommandTester;

final class TaskFailDetectionCommandTest extends TaskFailDetectionTestCase
{
    #[Test]
    public function definitionPreservesRequiredReceiverAndDefaultInterval(): void
    {
        $command = new TaskFailDetectionCommand($this->createDetectionService());

        $this->assertSame('mklowlevel:taskFailDetection', $command->getName());
        $this->assertTrue($command->getDefinition()->getArgument('receiver')->isRequired());
        $this->assertSame('3600', $command->getDefinition()->getOption('remember-after')->getDefault());
        $this->assertTrue($command->getDefinition()->getOption('remember-after')->isValueRequired());
    }

    /** @param array<string, string> $arguments */
    #[Test]
    #[DataProvider('invalidInputProvider')]
    public function invalidInputFailsBeforeDatabaseAccess(array $arguments): void
    {
        $command = new TaskFailDetectionCommand($this->createDetectionService());
        $this->connectionPool->expects($this->never())->method('getConnectionForTable');
        $this->mailer->expects($this->never())->method('send');
        $this->expectException(\Exception::class);

        (new CommandTester($command))->execute($arguments);
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function invalidInputProvider(): iterable
    {
        yield 'missing receiver' => [[]];
        yield 'invalid receiver' => [['receiver' => 'invalid']];
        yield 'several receivers' => [['receiver' => 'first@example.org,second@example.org']];
        foreach (['-1', '1.5', 'none', '', PHP_INT_MAX.'0'] as $interval) {
            yield 'invalid interval '.$interval => [['receiver' => 'dev@example.org', '--remember-after' => $interval]];
        }
    }

    #[Test]
    #[DataProvider('intervalProvider')]
    public function successfulChecksReportFindingsWithoutFailing(?string $interval, int $cutoff): void
    {
        $command = new TaskFailDetectionCommand($this->createDetectionService());
        $tester = new CommandTester($command);
        $arguments = ['receiver' => 'developer@example.org'];
        if (null !== $interval) {
            $arguments['--remember-after'] = $interval;
        }

        $this->assertSame(0, $tester->execute($arguments));
        $this->assertStringContainsString('Detected failed tasks: 0', $tester->getDisplay());
        $this->assertSame($cutoff, $this->statements[0]['params']['dcValue2']);
    }

    /** @return iterable<string, array{?string, int}> */
    public static function intervalProvider(): iterable
    {
        yield 'default' => [null, 1699996400];
        yield 'explicit interval' => ['60', 1699999940];
        yield 'zero interval' => ['0', 1700000000];
    }

    #[Test]
    public function detectedTasksAreReportedAsSuccess(): void
    {
        $command = new TaskFailDetectionCommand($this->createDetectionService([
            ['uid' => 7, 'tasktype' => 'example:import', 'lastexecution_failure' => 'Import failed'],
        ]));
        $this->mailer->expects($this->once())->method('send');
        $tester = new CommandTester($command);

        $this->assertSame(0, $tester->execute(['receiver' => 'developer@example.org']));
        $this->assertStringContainsString('Detected failed tasks: 1', $tester->getDisplay());
    }

    #[Test]
    public function applicationReportsDatabaseFailureWithNonzeroExit(): void
    {
        $command = new TaskFailDetectionCommand($this->createDetectionService());
        $this->connectionPool->method('getConnectionForTable')
            ->willThrowException(new \RuntimeException('DB unavailable'));
        $application = new Application();
        $application->setAutoExit(false);
        $application->addCommand($command);

        $tester = new ApplicationTester($application);

        $this->assertNotSame(0, $tester->run([
            'command' => 'mklowlevel:taskFailDetection', 'receiver' => 'developer@example.org',
        ]));
        $this->assertStringContainsString('DB unavailable', $tester->getDisplay());
    }
}
