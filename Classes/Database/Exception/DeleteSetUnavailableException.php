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

final class DeleteSetUnavailableException extends \RuntimeException
{
    public function __construct(string $name)
    {
        parent::__construct(
            sprintf('Delete set "%s" is missing or has an invalid table/where pair.', $name),
            1796976875,
        );
    }
}
