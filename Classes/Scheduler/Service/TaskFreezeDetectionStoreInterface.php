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

namespace DMK\Mklowlevel\Scheduler\Service;

use DMK\Mklowlevel\Scheduler\Dto\RunningTask;
use DMK\Mklowlevel\Scheduler\Exception\DetectionStoreFailedException;

interface TaskFreezeDetectionStoreInterface
{
    /**
     * Reset LENGTH(serialized_executions) = 0 OR freezedetected < cutoff.
     *
     * @throws DetectionStoreFailedException
     */
    public function resetMarkers(int $cutoff): void;

    /**
     * Find LENGTH(serialized_executions) > 0 AND freezedetected = 0
     * AND lastexecution_time < cutoff, using the latest parallel start.
     * No enabled-state or other restrictions or detector exclusions apply.
     *
     * @return list<RunningTask>
     *
     * @throws DetectionStoreFailedException
     */
    public function findFrozenTasks(int $cutoff): array;

    /**
     * Timestamp exactly the UIDs included in the accepted notification.
     *
     * @param list<int> $uids
     *
     * @throws DetectionStoreFailedException
     */
    public function markNotified(array $uids, int $timestamp): void;
}
