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

use DMK\Mklowlevel\Tests\Unit\TaskFailDetectionTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mime\Email;

final class TaskFailDetectionServiceTest extends TaskFailDetectionTestCase
{
    #[Test]
    public function usesMappedConnectionAndLegacyPredicatesThenMarksOnlyMailedUids(): void
    {
        $service = $this->createDetectionService([
            [
                'uid' => 7,
                'tasktype' => 'mklowlevel:taskFailDetection',
                'lastexecution_failure' => 'Own previous failure',
            ],
            ['uid' => 19, 'tasktype' => 'example:import', 'lastexecution_failure' => 'Import failed'],
        ]);
        $this->connectionPool->expects($this->once())->method('getConnectionForTable')
            ->with('tx_scheduler_task');
        $this->connectionPool->expects($this->never())->method('getConnectionByName');
        $this->mailer->expects($this->once())->method('send')->willReturnCallback(function (Email $email): void {
            $this->events[] = 'mail';
            $this->assertStringContainsString(
                'mklowlevel:taskFailDetection (Task UID: 7)',
                (string) $email->getTextBody(),
            );
            $this->assertCount(1, $this->statements);
        });

        $this->assertSame(2, $service->execute('developer@example.org'));
        $this->assertSame(['reset', 'select', 'mail', 'mark'], $this->events);
        $this->assertSame([
            'sql' => 'UPDATE "tx_scheduler_task" SET "faildetected" = :dcValue1 WHERE "faildetected" < :dcValue2',
            'params' => ['dcValue1' => 0, 'dcValue2' => 1699996400],
        ], $this->statements[0]);
        $this->assertSame([
            'sql' => 'SELECT "uid", "tasktype", "lastexecution_failure" FROM "tx_scheduler_task"'
                .' WHERE ("faildetected" = :dcValue1) AND ("lastexecution_failure" <> :dcValue2)'
                .' AND ("disable" = :dcValue3)',
            'params' => ['dcValue1' => 0, 'dcValue2' => '', 'dcValue3' => 0],
        ], $this->selection);
        $this->assertSame([
            'sql' => 'UPDATE "tx_scheduler_task" SET "faildetected" = :dcValue1 WHERE "uid" IN (:dcValue2)',
            'params' => ['dcValue1' => 1700000000, 'dcValue2' => [7, 19]],
        ], $this->statements[1]);
    }

    #[Test]
    public function emptySelectionSkipsNotificationAndMarkerUpdate(): void
    {
        $service = $this->createDetectionService();
        $this->mailer->expects($this->never())->method('send');

        $this->assertSame(0, $service->execute('developer@example.org', 0));
        $this->assertSame(['reset', 'select'], $this->events);
        $this->assertSame(1700000000, $this->statements[0]['params']['dcValue2']);
    }

    #[Test]
    public function mailFailureLeavesSelectedTasksUnmarked(): void
    {
        $service = $this->createDetectionService([
            ['uid' => 7, 'tasktype' => 'example:import', 'lastexecution_failure' => 'Import failed'],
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
    #[DataProvider('storedFailureProvider')]
    public function reportsReadableFailureOrOriginalValue(string $failure, string $message): void
    {
        $service = $this->createDetectionService([
            ['uid' => 7, 'tasktype' => null, 'lastexecution_failure' => $failure],
        ]);
        $this->mailer->expects($this->once())->method('send')->willReturnCallback(
            function (Email $email) use ($message): void {
                $this->assertSame("* Unknown task (Task UID: 7)\n  ".$message, $email->getTextBody());
            }
        );

        $this->assertSame(1, $service->execute('developer@example.org'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function storedFailureProvider(): iterable
    {
        yield 'serialized message' => [
            serialize(['message' => "Database failed\nDetails"]), "Database failed\nDetails",
        ];
        yield 'JSON message' => ['{"message":"Import failed"}', 'Import failed'];
        yield 'plain text' => ['Malformed: stored failure', 'Malformed: stored failure'];
        yield 'missing message' => [serialize(['code' => 42]), serialize(['code' => 42])];
    }
}
