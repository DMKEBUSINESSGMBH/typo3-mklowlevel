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

namespace DMK\Mklowlevel\Scheduler\Exception;

final class NotificationDeliveryFailedException extends \RuntimeException
{
    public function __construct(\Throwable $previous)
    {
        parent::__construct('Scheduler notification delivery failed.', 1794931883, $previous);
    }
}
