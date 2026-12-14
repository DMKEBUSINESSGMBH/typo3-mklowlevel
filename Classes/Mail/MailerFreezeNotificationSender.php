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
