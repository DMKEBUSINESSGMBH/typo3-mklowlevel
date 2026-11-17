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

namespace DMK\Mklowlevel\Tests\Unit\Fixture;

use DMK\Mklowlevel\Scheduler\Dto\DetectionResult;
use DMK\Mklowlevel\Scheduler\Dto\FailedTask;
use DMK\Mklowlevel\Scheduler\Dto\RunningTask;
use DMK\Mklowlevel\Scheduler\Exception\NotificationDeliveryFailedException;
use DMK\Mklowlevel\Scheduler\Service\FailureNotificationSenderInterface;
use DMK\Mklowlevel\Scheduler\Service\FreezeNotificationSenderInterface;

final class RecordingNotificationSender implements FailureNotificationSenderInterface, FreezeNotificationSenderInterface
{
    /** @var DetectionResult<FailedTask|RunningTask>|null */
    private ?DetectionResult $result = null;

    private string $receiver = '';

    private ?int $threshold = null;

    private int $sendCount = 0;

    public function __construct(
        private readonly DetectionTrace $trace,
        private readonly ?NotificationDeliveryFailedException $error = null,
    ) {
    }

    public function sendFailureNotification(string $receiver, DetectionResult $result): void
    {
        $this->record($receiver, $result);
    }

    public function sendFreezeNotification(string $receiver, DetectionResult $result, int $threshold): void
    {
        $this->threshold = $threshold;
        $this->record($receiver, $result);
    }

    /** @return DetectionResult<FailedTask|RunningTask>|null */
    public function getResult(): ?DetectionResult
    {
        return $this->result;
    }

    public function getReceiver(): string
    {
        return $this->receiver;
    }

    public function getThreshold(): ?int
    {
        return $this->threshold;
    }

    public function getSendCount(): int
    {
        return $this->sendCount;
    }

    /** @param DetectionResult<FailedTask|RunningTask> $result */
    private function record(string $receiver, DetectionResult $result): void
    {
        $this->trace->record('mail');
        ++$this->sendCount;
        $this->receiver = $receiver;
        $this->result = $result;
        if ($this->error instanceof NotificationDeliveryFailedException) {
            throw $this->error;
        }
    }
}
