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

namespace DMK\Mklowlevel\Tests\Unit\Fixture;

use DMK\Mklowlevel\Scheduler\Dto\RunningTask;
use DMK\Mklowlevel\Scheduler\Exception\DetectionStoreFailedException;
use DMK\Mklowlevel\Scheduler\Service\TaskFreezeDetectionStoreInterface;

final class RecordingTaskFreezeDetectionStore implements TaskFreezeDetectionStoreInterface
{
    private int $cutoff = 0;

    private int $selectionCutoff = 0;

    /** @var list<int> */
    private array $markedUids = [];

    private int $markedTimestamp = 0;

    /** @param list<RunningTask> $tasks */
    public function __construct(
        private readonly DetectionTrace $trace,
        private readonly array $tasks = [],
        private readonly ?string $failurePoint = null,
    ) {
    }

    public function resetMarkers(int $cutoff): void
    {
        $this->cutoff = $cutoff;
        $this->recordOperation('reset');
    }

    public function findFrozenTasks(int $cutoff): array
    {
        $this->selectionCutoff = $cutoff;
        $this->recordOperation('select');

        return $this->tasks;
    }

    public function markNotified(array $uids, int $timestamp): void
    {
        $this->recordOperation('mark');
        $this->markedUids = $uids;
        $this->markedTimestamp = $timestamp;
    }

    public function getSelectionCutoff(): int
    {
        return $this->selectionCutoff;
    }

    public function getCutoff(): int
    {
        return $this->cutoff;
    }

    /** @return list<int> */
    public function getMarkedUids(): array
    {
        return $this->markedUids;
    }

    public function getMarkedTimestamp(): int
    {
        return $this->markedTimestamp;
    }

    private function recordOperation(string $operation): void
    {
        $this->trace->record($operation);
        if ($operation === $this->failurePoint) {
            throw new DetectionStoreFailedException($operation, new \RuntimeException('Simulated database error'));
        }
    }
}
