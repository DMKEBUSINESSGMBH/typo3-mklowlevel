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

namespace DMK\Mklowlevel\Database\Dto;

use DMK\Mklowlevel\Database\Enum\DeleteMode;

final readonly class DeletionRequest
{
    public const DEFAULT_MODE = DeleteMode::Soft;

    public function __construct(
        private string $table,
        private string $where,
        private ?string $connectionName = null,
        private DeleteMode $mode = self::DEFAULT_MODE,
    ) {
    }

    public function getTable(): string
    {
        return $this->table;
    }

    public function getWhere(): string
    {
        return $this->where;
    }

    public function getConnectionName(): ?string
    {
        return $this->connectionName;
    }

    public function getMode(): DeleteMode
    {
        return $this->mode;
    }
}
