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

use Psr\Clock\ClockInterface;

final class FixedClock implements ClockInterface
{
    private int $readCount = 0;

    public function __construct(private readonly \DateTimeImmutable $timestamp)
    {
    }

    public function now(): \DateTimeImmutable
    {
        ++$this->readCount;

        return $this->timestamp;
    }

    public function getReadCount(): int
    {
        return $this->readCount;
    }
}
