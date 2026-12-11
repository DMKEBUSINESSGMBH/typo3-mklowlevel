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

namespace DMK\Mklowlevel\Database\Service;

use DMK\Mklowlevel\Database\Dto\DeleteSet;
use DMK\Mklowlevel\Database\Exception\DeleteSetUnavailableException;

interface DeleteSetProviderInterface
{
    /** @throws DeleteSetUnavailableException */
    public function getDeleteSet(string $name): DeleteSet;
}
