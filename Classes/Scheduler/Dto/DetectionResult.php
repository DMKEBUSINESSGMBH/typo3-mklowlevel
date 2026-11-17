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
