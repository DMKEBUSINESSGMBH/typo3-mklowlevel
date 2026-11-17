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
use DMK\Mklowlevel\Scheduler\Dto\RunningTask;
use DMK\Mklowlevel\Scheduler\Exception\NotificationDeliveryFailedException;

interface FreezeNotificationSenderInterface
{
    /**
     * @param DetectionResult<RunningTask> $result
     *
     * @throws NotificationDeliveryFailedException
     */
    public function sendFreezeNotification(string $receiver, DetectionResult $result, int $threshold): void;
}
