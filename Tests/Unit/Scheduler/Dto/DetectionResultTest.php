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

namespace DMK\Mklowlevel\Tests\Unit\Scheduler\Dto;

use DMK\Mklowlevel\Scheduler\Dto\DetectionResult;
use DMK\Mklowlevel\Scheduler\Dto\FailedTask;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DetectionResultTest extends TestCase
{
    #[Test]
    public function countAndUidsDescribeTheSameEntries(): void
    {
        $tasks = [new FailedTask(7, 'first', 'error'), new FailedTask(9, 'second', 'another')];
        $result = new DetectionResult(1700000000, $tasks);

        $this->assertSame($tasks, $result->getTasks());
        $this->assertSame(2, $result->getDetectedTaskCount());
        $this->assertSame([7, 9], $result->getTaskUids());
        $this->assertSame(1700000000, $result->getTimestamp());
    }

    #[Test]
    public function emptyResultHasZeroCountAndNoUids(): void
    {
        $result = new DetectionResult(1700000000, []);

        $this->assertSame(0, $result->getDetectedTaskCount());
        $this->assertSame([], $result->getTaskUids());
    }
}
