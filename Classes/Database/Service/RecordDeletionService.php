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
