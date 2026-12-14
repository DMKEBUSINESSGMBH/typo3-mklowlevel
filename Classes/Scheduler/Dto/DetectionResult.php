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

namespace DMK\Mklowlevel\Scheduler\Dto;

/** @template-covariant TTask of FailedTask|RunningTask */
final readonly class DetectionResult
{
    /** @param list<TTask> $tasks */
    public function __construct(private int $timestamp, private array $tasks)
    {
    }

    public function getTimestamp(): int
    {
        return $this->timestamp;
    }

    /** @return list<TTask> */
    public function getTasks(): array
    {
        return $this->tasks;
    }

    public function getDetectedTaskCount(): int
    {
        return count($this->tasks);
    }

    /** @return list<int> */
    public function getTaskUids(): array
    {
        return array_map(fn (FailedTask|RunningTask $task): int => $task->getUid(), $this->tasks);
    }
}
