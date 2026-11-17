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

use DMK\Mklowlevel\Scheduler\Dto\DetectionResult;
use DMK\Mklowlevel\Scheduler\Dto\FreezeDetectionRequest;
use DMK\Mklowlevel\Scheduler\Dto\RunningTask;
use DMK\Mklowlevel\Scheduler\Exception\DetectionStoreFailedException;
use DMK\Mklowlevel\Scheduler\Exception\NotificationDeliveryFailedException;
use Psr\Clock\ClockInterface;

final readonly class FreezeDetectionService
{
    public function __construct(
        private TaskFreezeDetectionStoreInterface $store,
        private FreezeNotificationSenderInterface $sender,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return DetectionResult<RunningTask>
     *
     * @throws DetectionStoreFailedException
     * @throws NotificationDeliveryFailedException
     */
    public function execute(FreezeDetectionRequest $request): DetectionResult
    {
        $timestamp = $this->clock->now()->getTimestamp();
        $threshold = $request->getThreshold();
        $this->store->resetMarkers($timestamp - $request->getRememberAfter());
        $tasks = $this->store->findFrozenTasks($timestamp - $threshold);
        $result = new DetectionResult($timestamp, $tasks);
        if (0 === $result->getDetectedTaskCount()) {
            return $result;
        }

        $this->sender->sendFreezeNotification($request->getReceiver(), $result, $threshold);
        $this->store->markNotified($result->getTaskUids(), $timestamp);

        return $result;
    }
}
