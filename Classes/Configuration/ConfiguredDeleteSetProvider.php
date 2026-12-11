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
