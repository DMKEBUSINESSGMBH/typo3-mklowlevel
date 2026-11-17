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

use DMK\Mklowlevel\Mail\MailerFreezeNotificationSender;
use DMK\Mklowlevel\Mail\NotificationTextRenderer;
use DMK\Mklowlevel\Scheduler\Dto\DetectionResult;
use DMK\Mklowlevel\Scheduler\Dto\RunningTask;
use DMK\Mklowlevel\Scheduler\Exception\NotificationDeliveryFailedException;
use DMK\Mklowlevel\Tests\Unit\Fixture\MailDeliveryFailureProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Exception\RfcComplianceException;
use TYPO3\CMS\Core\Mail\MailerInterface;

final class MailerFreezeNotificationSenderTest extends TestCase
{
    private const SUBJECT = 'mklowlevel:taskFreezeDetection - Possibly frozen Scheduler tasks';

    #[Test]
    public function sendsTextMailWithExistingSubjectToReceiver(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects($this->once())->method('send')->with($this->callback(
            fn (Email $email): bool => self::SUBJECT === $email->getSubject()
                && 'developer@example.org' === $email->getTo()[0]->getAddress()
                && str_contains((string) $email->getTextBody(), 'elapsed: 91 seconds; threshold: 90 seconds.'),
        ));
        $sender = $this->createSender($mailer);

        $sender->sendFreezeNotification('developer@example.org', $this->createResult(), 90);
    }

    #[Test]
    #[DataProviderExternal(MailDeliveryFailureProvider::class, 'deliveryFailureProvider')]
    public function translatesTransportFailureAndRetainsCause(\Throwable $cause): void
    {
        $mailer = $this->createStub(MailerInterface::class);
        $mailer->method('send')->willThrowException($cause);
        $sender = $this->createSender($mailer);
        try {
            $sender->sendFreezeNotification('developer@example.org', $this->createResult(), 90);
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
            $sender->sendFreezeNotification('invalid address', $this->createResult(), 90);
            $this->fail('Invalid message must fail.');
        } catch (NotificationDeliveryFailedException $exception) {
            $this->assertInstanceOf(RfcComplianceException::class, $exception->getPrevious());
        }
    }

    /** @return DetectionResult<RunningTask> */
    private function createResult(): DetectionResult
    {
        return new DetectionResult(1700000000, [new RunningTask(7, 'example:import', 1699999909)]);
    }

    private function createSender(MailerInterface $mailer): MailerFreezeNotificationSender
    {
        return new MailerFreezeNotificationSender($mailer, new NotificationTextRenderer());
    }
}
