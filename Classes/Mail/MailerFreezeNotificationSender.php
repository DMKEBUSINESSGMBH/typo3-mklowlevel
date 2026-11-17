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
use DMK\Mklowlevel\Scheduler\Exception\NotificationDeliveryFailedException;
use DMK\Mklowlevel\Scheduler\Service\FreezeNotificationSenderInterface;
use Symfony\Component\Mailer\Exception\ExceptionInterface as MailerException;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Exception\ExceptionInterface as MimeException;
use TYPO3\CMS\Core\Locking\Exception as LockingException;
use TYPO3\CMS\Core\Mail\MailerInterface;

final readonly class MailerFreezeNotificationSender implements FreezeNotificationSenderInterface
{
    private const SUBJECT = 'mklowlevel:taskFreezeDetection - Possibly frozen Scheduler tasks';

    public function __construct(private MailerInterface $mailer, private NotificationTextRenderer $renderer)
    {
    }

    public function sendFreezeNotification(string $receiver, DetectionResult $result, int $threshold): void
    {
        $text = $this->renderer->getFreezeText($result, $threshold);
        try {
            $this->mailer->send((new Email())->to($receiver)->subject(self::SUBJECT)->text($text));
        } catch (MailerException|MimeException|\RuntimeException|LockingException $exception) {
            throw new NotificationDeliveryFailedException($exception);
        }
    }
}
