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
