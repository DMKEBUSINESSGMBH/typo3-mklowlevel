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
