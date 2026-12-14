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

namespace DMK\Mklowlevel\Configuration;

use DMK\Mklowlevel\Database\Dto\DeleteSet;
use DMK\Mklowlevel\Database\Exception\DeleteSetUnavailableException;
use DMK\Mklowlevel\Database\Service\DeleteSetProviderInterface;

final readonly class ConfiguredDeleteSetProvider implements DeleteSetProviderInterface
{
    /**
     * Read the effective configuration directly. ExtensionConfiguration::get()
     * can synchronize and write configuration when a key is missing.
     *
     * @SuppressWarnings("PHPMD.Superglobals")
     */
    public function getDeleteSet(string $name): DeleteSet
    {
        $sets = $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['mklowlevel']['deleteSets'] ?? null;
        $pair = is_array($sets) ? ($sets[$name] ?? null) : null;
        if (!is_array($pair) || [0, 1] !== array_keys($pair)) {
            throw new DeleteSetUnavailableException($name);
        }

        [$table, $where] = $pair;
        if (!is_string($table) || !is_string($where) || '' === trim($table) || '' === trim($where)) {
            throw new DeleteSetUnavailableException($name);
        }

        return new DeleteSet($table, $where);
    }
}
