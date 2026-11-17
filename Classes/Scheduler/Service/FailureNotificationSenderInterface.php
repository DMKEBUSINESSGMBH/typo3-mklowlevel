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
use DMK\Mklowlevel\Scheduler\Dto\FailedTask;
use DMK\Mklowlevel\Scheduler\Exception\NotificationDeliveryFailedException;

interface FailureNotificationSenderInterface
{
    /**
     * @param DetectionResult<FailedTask> $result
     *
     * @throws NotificationDeliveryFailedException
     */
    public function sendFailureNotification(string $receiver, DetectionResult $result): void;
}
