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

use DMK\Mklowlevel\Scheduler\Dto\FailedTask;
use DMK\Mklowlevel\Scheduler\Exception\DetectionStoreFailedException;

interface TaskFailureDetectionStoreInterface
{
    /**
     * Reset faildetected < cutoff, independently of failure or enabled state.
     *
     * @throws DetectionStoreFailedException
     */
    public function resetMarkers(int $cutoff): void;

    /**
     * Find faildetected = 0 AND lastexecution_failure != '' AND disable = 0.
     * No additional restrictions or detector exclusions apply.
     *
     * @return list<FailedTask>
     *
     * @throws DetectionStoreFailedException
     */
    public function findFailedTasks(): array;

    /**
     * Timestamp exactly the UIDs included in the accepted notification.
     *
     * @param list<int> $uids
     *
     * @throws DetectionStoreFailedException
     */
    public function markNotified(array $uids, int $timestamp): void;
}
