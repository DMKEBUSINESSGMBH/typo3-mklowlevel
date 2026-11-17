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

use DMK\Mklowlevel\Database\Exception\RecordWriteFailedException;

interface RecordWriterInterface
{
    /** @throws RecordWriteFailedException */
    public function deleteRecords(string $table, string $where, ?string $connectionName): int;

    /** @throws RecordWriteFailedException */
    public function setFlag(string $table, string $where, string $field, ?string $connectionName): int;
}
