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

final readonly class FreezeDetectionRequest
{
    public const DEFAULT_THRESHOLD = 90;

    public const DEFAULT_REMEMBER_AFTER = 3600;

    public function __construct(
        private string $receiver,
        private int $threshold = self::DEFAULT_THRESHOLD,
        private int $rememberAfter = self::DEFAULT_REMEMBER_AFTER,
    ) {
    }

    public function getReceiver(): string
    {
        return $this->receiver;
    }

    public function getThreshold(): int
    {
        return $this->threshold;
    }

    public function getRememberAfter(): int
    {
        return $this->rememberAfter;
    }
}
