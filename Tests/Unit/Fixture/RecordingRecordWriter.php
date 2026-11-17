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
