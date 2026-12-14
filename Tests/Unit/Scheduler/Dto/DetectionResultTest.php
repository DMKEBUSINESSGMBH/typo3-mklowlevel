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
