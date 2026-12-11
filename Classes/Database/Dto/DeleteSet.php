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

final readonly class DeleteSet
{
    public function __construct(private string $table, private string $where)
    {
    }

    public function getTable(): string
    {
        return $this->table;
    }

    public function getWhere(): string
    {
        return $this->where;
    }
}
