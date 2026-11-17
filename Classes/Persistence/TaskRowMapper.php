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

namespace DMK\Mklowlevel\Persistence;

use DMK\Mklowlevel\Scheduler\Dto\FailedTask;
use DMK\Mklowlevel\Scheduler\Dto\RunningTask;

final readonly class TaskRowMapper
{
    public function __construct(private StoredFailureDecoder $decoder)
    {
    }

    /** @param array{uid: int|string, tasktype: string, lastexecution_failure: string} $row */
    public function toFailedTask(array $row): FailedTask
    {
        return new FailedTask(
            (int) $row['uid'],
            $this->getIdentifier($row['tasktype']),
            $this->decoder->getMessage($row['lastexecution_failure']),
        );
    }

    /** @param array{uid: int|string, tasktype: string, lastexecution_time: int|string} $row */
    public function toRunningTask(array $row): RunningTask
    {
        return new RunningTask(
            (int) $row['uid'],
            $this->getIdentifier($row['tasktype']),
            (int) $row['lastexecution_time'],
        );
    }

    private function getIdentifier(string $identifier): string
    {
        $trimmedIdentifier = trim($identifier);

        return '' === $trimmedIdentifier ? 'Unknown task' : $trimmedIdentifier;
    }
}
