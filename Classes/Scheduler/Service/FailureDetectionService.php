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

use DMK\Mklowlevel\Scheduler\Dto\DetectionResult;
use DMK\Mklowlevel\Scheduler\Dto\FailedTask;
use DMK\Mklowlevel\Scheduler\Dto\FailureDetectionRequest;
use DMK\Mklowlevel\Scheduler\Exception\DetectionStoreFailedException;
use DMK\Mklowlevel\Scheduler\Exception\NotificationDeliveryFailedException;
use Psr\Clock\ClockInterface;

final readonly class FailureDetectionService
{
    public function __construct(
        private TaskFailureDetectionStoreInterface $store,
        private FailureNotificationSenderInterface $sender,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return DetectionResult<FailedTask>
     *
     * @throws DetectionStoreFailedException
     * @throws NotificationDeliveryFailedException
     */
    public function execute(FailureDetectionRequest $request): DetectionResult
    {
        $timestamp = $this->clock->now()->getTimestamp();
        $this->store->resetMarkers($timestamp - $request->getRememberAfter());
        $tasks = $this->store->findFailedTasks();
        $result = new DetectionResult($timestamp, $tasks);
        if (0 === $result->getDetectedTaskCount()) {
            return $result;
        }

        $this->sender->sendFailureNotification($request->getReceiver(), $result);
        $this->store->markNotified($result->getTaskUids(), $timestamp);

        return $result;
    }
}
