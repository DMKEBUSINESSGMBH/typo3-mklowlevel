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

use DMK\Mklowlevel\Database\Dto\DeletionRequest;
use DMK\Mklowlevel\Database\Dto\DeletionResult;
use DMK\Mklowlevel\Database\Enum\DeleteMode;
use DMK\Mklowlevel\Database\Exception\DeletionFieldUnavailableException;
use DMK\Mklowlevel\Database\Exception\RecordWriteFailedException;

final readonly class RecordDeletionService
{
    public function __construct(
        private RecordWriterInterface $writer,
        private DeletionFieldProviderInterface $fields,
    ) {
    }

    /**
     * @throws DeletionFieldUnavailableException
     * @throws RecordWriteFailedException
     */
    public function execute(DeletionRequest $request): DeletionResult
    {
        $table = $request->getTable();
        $where = $request->getWhere();
        $connectionName = $request->getConnectionName();
        $mode = $request->getMode();
        if (DeleteMode::Hard === $mode) {
            $affectedRows = $this->writer->deleteRecords($table, $where, $connectionName);

            return new DeletionResult($affectedRows);
        }

        $field = match ($mode) {
            DeleteMode::Disable => $this->fields->getDisabledField($table),
            DeleteMode::Soft => $this->fields->getDeleteField($table),
        };

        $affectedRows = $this->writer->setFlag($table, $where, $field, $connectionName);

        return new DeletionResult($affectedRows);
    }
}
