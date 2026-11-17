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

namespace DMK\Mklowlevel\Tests\Unit\Mail;

use DMK\Mklowlevel\Mail\NotificationTextRenderer;
use DMK\Mklowlevel\Scheduler\Dto\DetectionResult;
use DMK\Mklowlevel\Scheduler\Dto\FailedTask;
use DMK\Mklowlevel\Scheduler\Dto\RunningTask;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class NotificationTextRendererTest extends TestCase
{
    #[Test]
    public function failureTextListsEveryTaskAndPreservesMultilineMessages(): void
    {
        $result = new DetectionResult(1700000000, [
            new FailedTask(7, 'example:first', 'First failure'),
            new FailedTask(9, 'ExampleTask', "Second\nline"),
        ]);

        $this->assertSame(
            "* example:first (Task UID: 7)\n  First failure\n\n* ExampleTask (Task UID: 9)\n  Second\nline",
            (new NotificationTextRenderer())->getFailureText($result),
        );
    }

    #[Test]
    public function freezeTextListsLastStartElapsedSecondsAndThreshold(): void
    {
        $result = new DetectionResult(1700000000, [
            new RunningTask(7, 'example:import', 1699999909),
            new RunningTask(9, 'example:cleanup', 1699999800),
        ]);

        $this->assertSame(
            "* example:import (Task UID: 7)\n"
            ."  Last start: 1699999909; elapsed: 91 seconds; threshold: 90 seconds.\n\n"
            ."* example:cleanup (Task UID: 9)\n"
            .'  Last start: 1699999800; elapsed: 200 seconds; threshold: 90 seconds.',
            (new NotificationTextRenderer())->getFreezeText($result, 90),
        );
    }
}
