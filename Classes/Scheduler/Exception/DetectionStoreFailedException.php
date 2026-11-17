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

final class DetectionStoreFailedException extends \RuntimeException
{
    public function __construct(string $operation, \Throwable $previous)
    {
        parent::__construct(
            sprintf('Scheduler detection database operation "%s" failed.', $operation),
            1794931882,
            $previous,
        );
    }
}
