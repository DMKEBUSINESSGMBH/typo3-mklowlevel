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

namespace DMK\Mklowlevel\Tests\Unit\Service;

use DMK\Mklowlevel\Tests\Unit\TaskFreezeDetectionTestCase;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mime\Email;

final class TaskFreezeDetectionServiceTest extends TaskFreezeDetectionTestCase
{
    #[Test]
    public function usesMappedConnectionAndLatestStartThenMarksOnlyMailedUids(): void
    {
        $service = $this->createDetectionService([
            ['uid' => 7, 'tasktype' => 'mklowlevel:taskFreezeDetection', 'lastexecution_time' => 1699999909],
            ['uid' => 19, 'tasktype' => 'example:import', 'lastexecution_time' => 1699999700],
        ]);
        $this->connectionPool->expects($this->once())->method('getConnectionForTable')
            ->with('tx_scheduler_task');
        $this->connectionPool->expects($this->never())->method('getConnectionByName');
        $this->context->expects($this->once())->method('getPropertyFromAspect');
        $this->mailer->expects($this->once())->method('send')->willReturnCallback(function (Email $email): void {
            $this->events[] = 'mail';
            $this->assertSame('developer@example.org', $email->getTo()[0]->getAddress());
            $this->assertSame(
                'mklowlevel:taskFreezeDetection - Possibly frozen Scheduler tasks',
                $email->getSubject(),
            );
            $this->assertSame(
                "* mklowlevel:taskFreezeDetection (Task UID: 7)\n"
                    .'  Last start: 1699999909; elapsed: 91 seconds; threshold: 90 seconds.'
                    ."\n\n* example:import (Task UID: 19)\n"
                    .'  Last start: 1699999700; elapsed: 300 seconds; threshold: 90 seconds.',
                $email->getTextBody(),
            );
            $this->assertNull($email->getHtmlBody());
            $this->assertCount(1, $this->statements);
        });

        $this->assertSame(2, $service->execute('developer@example.org'));
        $this->assertSame(['reset', 'select', 'mail', 'mark'], $this->events);
        $this->assertSame([
            'sql' => 'UPDATE "tx_scheduler_task" SET "freezedetected" = :dcValue1'
                .' WHERE ((LENGTH("serialized_executions") = :dcValue2) OR ("freezedetected" < :dcValue3))',
            'params' => ['dcValue1' => 0, 'dcValue2' => 0, 'dcValue3' => 1699996400],
        ], $this->statements[0]);
        $this->assertSame([
            'sql' => 'SELECT "uid", "tasktype", "lastexecution_time" FROM "tx_scheduler_task"'
                .' WHERE (LENGTH("serialized_executions") > :dcValue1) AND ("freezedetected" = :dcValue2)'
                .' AND ("lastexecution_time" < :dcValue3)',
            'params' => ['dcValue1' => 0, 'dcValue2' => 0, 'dcValue3' => 1699999910],
        ], $this->selection);
        $this->assertSame([
            'sql' => 'UPDATE "tx_scheduler_task" SET "freezedetected" = :dcValue1 WHERE "uid" IN (:dcValue2)',
            'params' => ['dcValue1' => 1700000000, 'dcValue2' => [7, 19]],
        ], $this->statements[1]);
    }

    #[Test]
    public function emptySelectionSkipsNotificationAndMarkerUpdateWithZeroReminderInterval(): void
    {
        $service = $this->createDetectionService();
        $this->mailer->expects($this->never())->method('send');

        $this->assertSame(0, $service->execute('developer@example.org', 10, 0));
        $this->assertSame(['reset', 'select'], $this->events);
        $this->assertSame(1700000000, $this->statements[0]['params']['dcValue3']);
        $this->assertSame(1699999990, $this->selection['params']['dcValue3']);
    }

    #[Test]
    public function mailFailureLeavesSelectedTasksUnmarked(): void
    {
        $service = $this->createDetectionService([
            ['uid' => 7, 'tasktype' => 'example:import', 'lastexecution_time' => 1699999909],
        ]);
        $this->mailer->expects($this->once())->method('send')
            ->willThrowException(new \RuntimeException('SMTP failure'));

        try {
            $service->execute('developer@example.org');
            $this->fail('The mail error must propagate.');
        } catch (\RuntimeException $runtimeException) {
            $this->assertSame('SMTP failure', $runtimeException->getMessage());
        }

        $this->assertSame(['reset', 'select'], $this->events);
    }

    #[Test]
    public function missingIdentifierKeepsUidAndTimingInformation(): void
    {
        $service = $this->createDetectionService([
            ['uid' => 7, 'tasktype' => null, 'lastexecution_time' => 1699999909],
        ]);
        $this->mailer->expects($this->once())->method('send')->willReturnCallback(function (Email $email): void {
            $this->assertSame(
                "* Unknown task (Task UID: 7)\n"
                    .'  Last start: 1699999909; elapsed: 91 seconds; threshold: 60 seconds.',
                $email->getTextBody(),
            );
        });

        $this->assertSame(1, $service->execute('developer@example.org', 60));
    }
}
