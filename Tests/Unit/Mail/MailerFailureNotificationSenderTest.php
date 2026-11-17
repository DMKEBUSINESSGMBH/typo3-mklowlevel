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

use DMK\Mklowlevel\Mail\MailerFailureNotificationSender;
use DMK\Mklowlevel\Mail\NotificationTextRenderer;
use DMK\Mklowlevel\Scheduler\Dto\DetectionResult;
use DMK\Mklowlevel\Scheduler\Dto\FailedTask;
use DMK\Mklowlevel\Scheduler\Exception\NotificationDeliveryFailedException;
use DMK\Mklowlevel\Tests\Unit\Fixture\MailDeliveryFailureProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Exception\RfcComplianceException;
use TYPO3\CMS\Core\Mail\MailerInterface;

final class MailerFailureNotificationSenderTest extends TestCase
{
    private const SUBJECT = 'mklowlevel:taskFailDetection - Failed Scheduler tasks';

    #[Test]
    public function sendsTextMailWithExistingSubjectToReceiver(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects($this->once())->method('send')->with($this->callback(
            fn (Email $email): bool => self::SUBJECT === $email->getSubject()
                && 'developer@example.org' === $email->getTo()[0]->getAddress()
                && str_contains((string) $email->getTextBody(), "* example:import (Task UID: 7)\n  failed"),
        ));
        $sender = $this->createSender($mailer);

        $sender->sendFailureNotification('developer@example.org', $this->createResult());
    }

    #[Test]
    #[DataProviderExternal(MailDeliveryFailureProvider::class, 'deliveryFailureProvider')]
    public function translatesTransportFailureAndRetainsCause(\Throwable $cause): void
    {
        $mailer = $this->createStub(MailerInterface::class);
        $mailer->method('send')->willThrowException($cause);
        $sender = $this->createSender($mailer);
        try {
            $sender->sendFailureNotification('developer@example.org', $this->createResult());
            $this->fail('Delivery must fail.');
        } catch (NotificationDeliveryFailedException $exception) {
            $this->assertSame($cause, $exception->getPrevious());
            $this->assertStringNotContainsString('secret', $exception->getMessage());
            $this->assertStringNotContainsString('developer@example.org', $exception->getMessage());
        }
    }

    #[Test]
    public function translatesMessageConstructionFailure(): void
    {
        $sender = $this->createSender($this->createStub(MailerInterface::class));
        try {
            $sender->sendFailureNotification('invalid address', $this->createResult());
            $this->fail('Invalid message must fail.');
        } catch (NotificationDeliveryFailedException $exception) {
            $this->assertInstanceOf(RfcComplianceException::class, $exception->getPrevious());
        }
    }

    /** @return DetectionResult<FailedTask> */
    private function createResult(): DetectionResult
    {
        return new DetectionResult(1700000000, [new FailedTask(7, 'example:import', 'failed')]);
    }

    private function createSender(MailerInterface $mailer): MailerFailureNotificationSender
    {
        return new MailerFailureNotificationSender($mailer, new NotificationTextRenderer());
    }
}
