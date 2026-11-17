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

final readonly class RunningTask
{
    public function __construct(private int $uid, private string $identifier, private int $lastStart)
    {
    }

    public function getUid(): int
    {
        return $this->uid;
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    public function getLastStart(): int
    {
        return $this->lastStart;
    }

    public function getElapsedSecondsAt(int $timestamp): int
    {
        return $timestamp - $this->lastStart;
    }
}
