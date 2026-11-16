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

namespace DMK\Mklowlevel\Tests\Unit\Service;

use DMK\Mklowlevel\Service\SchedulerTaskNotificationService;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mime\Email;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class SchedulerTaskNotificationServiceTest extends UnitTestCase
{
    #[Test]
    public function sendsOneTextEmailWithAllTaskIdentifiersAndErrors(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects($this->once())->method('send')->willReturnCallback(function (Email $email): void {
            $this->assertSame('developer@example.org', $email->getTo()[0]->getAddress());
            $this->assertSame('Scheduler failure report', $email->getSubject());
            $this->assertSame(
                "* example:first (Task UID: 7)\n  First failure\n\n* ExampleTask (Task UID: 9)\n  Second\nline",
                $email->getTextBody(),
            );
            $this->assertNull($email->getHtmlBody());
        });
        $service = new SchedulerTaskNotificationService($mailer);

        $service->notify('developer@example.org', 'Scheduler failure report', [
            ['uid' => 7, 'identifier' => 'example:first', 'message' => 'First failure'],
            ['uid' => 9, 'identifier' => 'ExampleTask', 'message' => "Second\nline"],
        ]);
    }
}
