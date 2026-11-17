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

namespace DMK\Mklowlevel\Tests\Unit\Fixture;

use Symfony\Component\Mailer\Exception\TransportException;
use TYPO3\CMS\Core\Locking\Exception\LockAcquireException;
use TYPO3\CMS\Core\Locking\Exception\LockAcquireWouldBlockException;
use TYPO3\CMS\Core\Locking\Exception\LockCreateException;

final class MailDeliveryFailureProvider
{
    /** @return iterable<string, array{\Throwable}> */
    public static function deliveryFailureProvider(): iterable
    {
        yield 'Symfony transport' => [new TransportException('secret transport configuration')];
        yield 'TYPO3 mbox write' => [new \RuntimeException('secret mbox path', 1291064151)];
        yield 'lock creation' => [new LockCreateException('secret lock path')];
        yield 'lock acquisition' => [new LockAcquireException('secret lock path')];
        yield 'lock contention' => [new LockAcquireWouldBlockException('secret lock path')];
    }
}
