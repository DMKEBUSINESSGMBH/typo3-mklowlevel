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

use DMK\Mklowlevel\Command\TaskFreezeDetectionCommand;
use DMK\Mklowlevel\Tests\Unit\TaskFreezeDetectionTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\Console\Tester\CommandTester;

final class TaskFreezeDetectionCommandTest extends TaskFreezeDetectionTestCase
{
    #[Test]
    public function definitionPreservesRequiredReceiverAndOptionNamesAndDefaults(): void
    {
        $command = new TaskFreezeDetectionCommand($this->createDetectionService());

        $this->assertSame('mklowlevel:taskFreezeDetection', $command->getName());
        $this->assertTrue($command->getDefinition()->getArgument('receiver')->isRequired());
        $this->assertSame('90', $command->getDefinition()->getOption('threshold')->getDefault());
        $this->assertSame('3600', $command->getDefinition()->getOption('rememberAfter')->getDefault());
        $this->assertTrue($command->getDefinition()->getOption('threshold')->isValueRequired());
        $this->assertTrue($command->getDefinition()->getOption('rememberAfter')->isValueRequired());
    }

    /** @param array<string, string|null> $arguments */
    #[Test]
    #[DataProvider('invalidInputProvider')]
    public function invalidInputFailsBeforeDatabaseAccess(array $arguments): void
    {
        $command = new TaskFreezeDetectionCommand($this->createDetectionService());
        $this->connectionPool->expects($this->never())->method('getConnectionForTable');
        $this->mailer->expects($this->never())->method('send');
        $this->expectException(\Exception::class);

        (new CommandTester($command))->execute($arguments);
    }

    /** @return iterable<string, array{array<string, string|null>}> */
    public static function invalidInputProvider(): iterable
    {
        yield 'missing receiver' => [[]];
        yield 'invalid receiver' => [['receiver' => 'invalid']];
        yield 'several receivers' => [['receiver' => 'first@example.org,second@example.org']];
        foreach (['9', '-1', '10.5', 'none', '', null, PHP_INT_MAX.'0'] as $value) {
            yield 'invalid threshold '.($value ?? 'missing') => [[
                'receiver' => 'developer@example.org', '--threshold' => $value,
            ]];
        }

        foreach (['-1', '1.5', 'none', '', null, PHP_INT_MAX.'0'] as $value) {
            yield 'invalid reminder '.($value ?? 'missing') => [[
                'receiver' => 'developer@example.org', '--rememberAfter' => $value,
            ]];
        }
    }

    /** @param array<string, string> $options */
    #[Test]
    #[DataProvider('intervalProvider')]
    public function validIntervalsReportZeroFindings(array $options, int $thresholdCutoff, int $reminderCutoff): void
    {
        $tester = new CommandTester(new TaskFreezeDetectionCommand($this->createDetectionService()));

        $this->assertSame(0, $tester->execute(['receiver' => 'developer@example.org', ...$options]));
        $this->assertStringContainsString('Detected frozen tasks: 0', $tester->getDisplay());
        $this->assertSame($thresholdCutoff, $this->selection['params']['dcValue3']);
        $this->assertSame($reminderCutoff, $this->statements[0]['params']['dcValue3']);
    }

    /** @return iterable<string, array{array<string, string>, int, int}> */
    public static function intervalProvider(): iterable
    {
        yield 'defaults' => [[], 1699999910, 1699996400];
        yield 'explicit intervals' => [
            ['--threshold' => '300', '--rememberAfter' => '7200'], 1699999700, 1699992800,
        ];
        yield 'minimum threshold and zero reminder' => [
            ['--threshold' => '10', '--rememberAfter' => '0'], 1699999990, 1700000000,
        ];
    }

    #[Test]
    public function detectedTasksAreReportedAsSuccess(): void
    {
        $command = new TaskFreezeDetectionCommand($this->createDetectionService([
            ['uid' => 7, 'tasktype' => 'example:import', 'lastexecution_time' => 1699999909],
        ]));
        $this->mailer->expects($this->once())->method('send');
        $tester = new CommandTester($command);

        $this->assertSame(0, $tester->execute(['receiver' => 'developer@example.org']));
        $this->assertStringContainsString('Detected frozen tasks: 1', $tester->getDisplay());
    }

    #[Test]
    #[DataProvider('executionErrorProvider')]
    public function applicationReportsExecutionErrorsWithNonzeroExit(string $source): void
    {
        $command = new TaskFreezeDetectionCommand($this->createDetectionService([
            ['uid' => 7, 'tasktype' => 'example:import', 'lastexecution_time' => 1699999909],
        ]));
        if ('database' === $source) {
            $this->connectionPool->method('getConnectionForTable')
                ->willThrowException(new \RuntimeException('Execution failed'));
        }

        if ('mail' === $source) {
            $this->mailer->method('send')->willThrowException(new \RuntimeException('Execution failed'));
        }

        $application = new Application();
        $application->setAutoExit(false);
        $application->addCommand($command);

        $tester = new ApplicationTester($application);

        $this->assertNotSame(0, $tester->run([
            'command' => 'mklowlevel:taskFreezeDetection', 'receiver' => 'developer@example.org',
        ]));
        $this->assertStringContainsString('Execution failed', $tester->getDisplay());
    }

    /** @return iterable<string, array{string}> */
    public static function executionErrorProvider(): iterable
    {
        yield 'database error' => ['database'];
        yield 'mail error' => ['mail'];
    }
}
