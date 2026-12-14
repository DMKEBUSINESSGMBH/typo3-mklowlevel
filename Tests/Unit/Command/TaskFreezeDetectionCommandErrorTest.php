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
use DMK\Mklowlevel\Scheduler\Exception\NotificationDeliveryFailedException;
use DMK\Mklowlevel\Scheduler\Service\FreezeDetectionService;
use DMK\Mklowlevel\Tests\Unit\Fixture\DetectionTrace;
use DMK\Mklowlevel\Tests\Unit\Fixture\FixedClock;
use DMK\Mklowlevel\Tests\Unit\Fixture\RecordingNotificationSender;
use DMK\Mklowlevel\Tests\Unit\Fixture\RecordingTaskFreezeDetectionStore;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Tester\CommandTester;

final class TaskFreezeDetectionCommandErrorTest extends TestCase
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
    public function databaseFailureReturnsNonzeroAndLogsOnce(): void
    {
        $this->store = new RecordingTaskFreezeDetectionStore($this->trace, failurePoint: 'select');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error')->willReturnCallback(
            function (string $message, array $context): void {
                $this->assertSame('Scheduler freeze detection failed: {reason}', $message);
                $this->assertSame(
                    'Scheduler detection database operation "select" failed.'
                    .' Cause: RuntimeException: Simulated database error',
                    $context['reason'],
                );
                $this->assertArrayHasKey('exception', $context);
            },
        );
        $tester = new CommandTester($this->createCommand($logger));

        $this->assertSame(1, $tester->execute(['receiver' => 'dev@example.org']));
        $this->assertStringContainsString('Simulated database error', $tester->getDisplay());
        $this->assertStringNotContainsString('Detected frozen tasks:', $tester->getDisplay());
    }

    #[Test]
    public function mailFailureReturnsNonzeroAndLogsOnce(): void
    {
        $this->store = new RecordingTaskFreezeDetectionStore($this->trace, [new RunningTask(7, 'task', 1699999909)]);
        $cause = new NotificationDeliveryFailedException(new \RuntimeException('Mail error'));
        $this->sender = new RecordingNotificationSender($this->trace, $cause);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error')
            ->with('Scheduler freeze detection failed: {reason}', [
                'reason' => 'Scheduler notification delivery failed. Cause: RuntimeException: Mail error',
                'exception' => $cause,
            ]);
        $tester = new CommandTester($this->createCommand($logger));

        $this->assertSame(1, $tester->execute(['receiver' => 'dev@example.org']));
        $this->assertStringContainsString('Cause: RuntimeException: Mail error', $tester->getDisplay());
        $this->assertSame([], $this->store->getMarkedUids());
    }

    private function createCommand(LoggerInterface $logger): TaskFreezeDetectionCommand
    {
        return new TaskFreezeDetectionCommand(new FreezeDetectionService(
            $this->store,
            $this->sender,
            new FixedClock(new \DateTimeImmutable('@1700000000')),
        ), $logger, new ExceptionChainRenderer());
    }
}
