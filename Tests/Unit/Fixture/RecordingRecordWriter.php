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

namespace DMK\Mklowlevel\Tests\Unit\Fixture;

use DMK\Mklowlevel\Database\Exception\RecordWriteFailedException;
use DMK\Mklowlevel\Database\Service\RecordWriterInterface;

final class RecordingRecordWriter implements RecordWriterInterface
{
    private int $writeCount = 0;

    private string $table = '';

    private string $where = '';

    private ?string $connectionName = null;

    private ?string $field = null;

    public function __construct(
        private readonly int $affectedRows = 0,
        private readonly ?RecordWriteFailedException $error = null,
    ) {
    }

    public function deleteRecords(string $table, string $where, ?string $connectionName): int
    {
        return $this->recordWrite($table, $where, $connectionName);
    }

    public function setFlag(string $table, string $where, string $field, ?string $connectionName): int
    {
        $this->field = $field;

        return $this->recordWrite($table, $where, $connectionName);
    }

    public function getWriteCount(): int
    {
        return $this->writeCount;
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

    public function getField(): ?string
    {
        return $this->field;
    }

    private function recordWrite(string $table, string $where, ?string $connectionName): int
    {
        ++$this->writeCount;
        $this->table = $table;
        $this->where = $where;
        $this->connectionName = $connectionName;
        if ($this->error instanceof RecordWriteFailedException) {
            throw $this->error;
        }

        return $this->affectedRows;
    }
}
