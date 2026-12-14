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
