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

namespace DMK\Mklowlevel\Mail;

use DMK\Mklowlevel\Scheduler\Dto\DetectionResult;
use DMK\Mklowlevel\Scheduler\Dto\FailedTask;
use DMK\Mklowlevel\Scheduler\Dto\RunningTask;

final class NotificationTextRenderer
{
    /** @param DetectionResult<FailedTask> $result */
    public function getFailureText(DetectionResult $result): string
    {
        return $this->getText(array_map(
            fn (FailedTask $task): string => $this->getEntryText(
                $task->getIdentifier(),
                $task->getUid(),
                $task->getMessage(),
            ),
            $result->getTasks(),
        ));
    }

    /** @param DetectionResult<RunningTask> $result */
    public function getFreezeText(DetectionResult $result, int $threshold): string
    {
        return $this->getText(array_map(
            fn (RunningTask $task): string => $this->getEntryText($task->getIdentifier(), $task->getUid(), sprintf(
                'Last start: %d; elapsed: %d seconds; threshold: %d seconds.',
                $task->getLastStart(),
                $task->getElapsedSecondsAt($result->getTimestamp()),
                $threshold,
            )),
            $result->getTasks(),
        ));
    }

    /** @param list<string> $entries */
    private function getText(array $entries): string
    {
        return implode("\n\n", $entries);
    }

    private function getEntryText(string $identifier, int $uid, string $details): string
    {
        return sprintf("* %s (Task UID: %d)\n  %s", $identifier, $uid, $details);
    }
}
