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

namespace DMK\Mklowlevel\Database\Exception;

final class RecordWriteFailedException extends \RuntimeException
{
    public function __construct(string $table, string $operation, \Throwable $previous)
    {
        parent::__construct(
            sprintf('Record operation "%s" failed for table "%s".', $operation, $table),
            1794931649,
            $previous,
        );
    }
}
