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

namespace DMK\Mklowlevel\Service;

use Symfony\Component\Mime\Email;
use TYPO3\CMS\Core\Mail\MailerInterface;

final readonly class SchedulerTaskNotificationService
{
    public function __construct(private MailerInterface $mailer)
    {
    }

    /** @param list<array{uid: int, identifier: string, message: string}> $tasks */
    public function notify(string $receiver, string $subject, array $tasks): void
    {
        $messages = [];
        foreach ($tasks as $task) {
            $messages[] = sprintf(
                "* %s (Task UID: %d)\n  %s",
                $task['identifier'],
                $task['uid'],
                $task['message'],
            );
        }

        $this->mailer->send(
            (new Email())->to($receiver)->subject($subject)->text(implode("\n\n", $messages))
        );
    }
}
