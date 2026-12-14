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

namespace DMK\Mklowlevel\Tests\Unit\Scheduler\Service;

use DMK\Mklowlevel\Scheduler\Dto\FreezeDetectionRequest;
use DMK\Mklowlevel\Scheduler\Dto\RunningTask;
use DMK\Mklowlevel\Scheduler\Exception\DetectionStoreFailedException;
use DMK\Mklowlevel\Scheduler\Exception\NotificationDeliveryFailedException;
use DMK\Mklowlevel\Scheduler\Service\FreezeDetectionService;
use DMK\Mklowlevel\Tests\Unit\Fixture\DetectionTrace;
use DMK\Mklowlevel\Tests\Unit\Fixture\FixedClock;
use DMK\Mklowlevel\Tests\Unit\Fixture\RecordingNotificationSender;
use DMK\Mklowlevel\Tests\Unit\Fixture\RecordingTaskFreezeDetectionStore;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class FreezeDetectionServiceTest extends TestCase
{
    #[Test]
    public function mailsAndReturnsTheSameResultAfterMarkingExactlyThoseTasks(): void
    {
        $trace = new DetectionTrace();
        $tasks = [new RunningTask(7, 'example:import', 1699999909), new RunningTask(9, 'example:cleanup', 1699999800)];
        $store = new RecordingTaskFreezeDetectionStore($trace, $tasks);
        $sender = new RecordingNotificationSender($trace);
        $clock = new FixedClock(new \DateTimeImmutable('@1700000000'));
        $service = new FreezeDetectionService($store, $sender, $clock);

        $result = $service->execute(new FreezeDetectionRequest('developer@example.org'));

        $this->assertSame($result, $sender->getResult());
        $this->assertSame($tasks, $result->getTasks());
        $this->assertSame(90, $sender->getThreshold());
        $this->assertSame(1699999910, $store->getSelectionCutoff());
        $this->assertSame(2, $result->getDetectedTaskCount());
        $this->assertSame([7, 9], $store->getMarkedUids());
        $this->assertSame(1700000000, $store->getMarkedTimestamp());
        $this->assertSame(1699996400, $store->getCutoff());
        $this->assertSame(['reset', 'select', 'mail', 'mark'], $trace->getOperations());
        $this->assertSame(1, $clock->getReadCount());
        $this->assertSame('developer@example.org', $sender->getReceiver());
    }

    #[Test]
    #[DataProvider('intervalProvider')]
    public function emptyResultSkipsMailAndMarking(int $interval, int $cutoff): void
    {
        $trace = new DetectionTrace();
        $store = new RecordingTaskFreezeDetectionStore($trace);
        $sender = new RecordingNotificationSender($trace);
        $service = new FreezeDetectionService($store, $sender, new FixedClock(new \DateTimeImmutable('@1700000000')));

        $result = $service->execute(new FreezeDetectionRequest('developer@example.org', rememberAfter: $interval));

        $this->assertSame(0, $result->getDetectedTaskCount());
        $this->assertSame(1700000000, $result->getTimestamp());
        $this->assertSame($cutoff, $store->getCutoff());
        $this->assertSame(0, $sender->getSendCount());
        $this->assertSame(['reset', 'select'], $trace->getOperations());
    }

    /** @return iterable<string, array{int, int}> */
    public static function intervalProvider(): iterable
    {
        yield 'default' => [3600, 1699996400];
        yield 'explicit' => [7200, 1699992800];
        yield 'zero' => [0, 1700000000];
    }

    #[Test]
    public function mailFailureLeavesSelectedTasksUnmarked(): void
    {
        $trace = new DetectionTrace();
        $store = new RecordingTaskFreezeDetectionStore($trace, [new RunningTask(7, 'task', 1699999909)]);
        $cause = new NotificationDeliveryFailedException(new \RuntimeException('Mail error'));
        $sender = new RecordingNotificationSender($trace, $cause);
        $service = new FreezeDetectionService($store, $sender, new FixedClock(new \DateTimeImmutable('@1700000000')));
        try {
            $service->execute(new FreezeDetectionRequest('developer@example.org'));
            $this->fail('Mail failure must propagate.');
        } catch (NotificationDeliveryFailedException $exception) {
            $this->assertSame($cause, $exception);
            $this->assertSame([], $store->getMarkedUids());
            $this->assertSame(['reset', 'select', 'mail'], $trace->getOperations());
        }
    }

    /** @param list<string> $operations */
    #[Test]
    #[DataProvider('storeFailureProvider')]
    public function storeFailureStopsTheWorkflow(string $failurePoint, array $operations): void
    {
        $trace = new DetectionTrace();
        $store = new RecordingTaskFreezeDetectionStore($trace, [new RunningTask(7, 'task', 1699999909)], $failurePoint);
        $sender = new RecordingNotificationSender($trace);
        $service = new FreezeDetectionService($store, $sender, new FixedClock(new \DateTimeImmutable('@1700000000')));
        try {
            $service->execute(new FreezeDetectionRequest('developer@example.org'));
            $this->fail('Database failure must propagate.');
        } catch (DetectionStoreFailedException) {
            $this->assertSame($operations, $trace->getOperations());
        }
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function storeFailureProvider(): iterable
    {
        yield 'reset' => ['reset', ['reset']];
        yield 'select' => ['select', ['reset', 'select']];
        yield 'mark after accepted mail' => ['mark', ['reset', 'select', 'mail', 'mark']];
    }
}
