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

final class DeletionFieldUnavailableException extends \RuntimeException
{
    public function __construct(string $table, string $configuration, ?\Throwable $previous = null)
    {
        parent::__construct(
            sprintf('Table "%s" requires usable TCA %s configuration.', $table, $configuration),
            1794931648,
            $previous,
        );
    }
}
