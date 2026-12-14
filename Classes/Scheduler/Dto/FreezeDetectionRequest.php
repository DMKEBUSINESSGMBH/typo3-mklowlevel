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
