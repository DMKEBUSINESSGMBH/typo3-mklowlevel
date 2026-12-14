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

namespace DMK\Mklowlevel\Persistence;

use DMK\Mklowlevel\Database\Exception\RecordWriteFailedException;
use DMK\Mklowlevel\Database\Service\RecordWriterInterface;
use Doctrine\DBAL\Exception as DatabaseException;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

final readonly class DatabaseRecordWriter implements RecordWriterInterface
{
    public function __construct(private ConnectionPool $connectionPool)
    {
    }

    public function deleteRecords(string $table, string $where, ?string $connectionName): int
    {
        $queryBuilder = $this->getQueryBuilder($table, $connectionName);
        try {
            return $queryBuilder->delete($table)->where($where)->executeStatement();
        } catch (DatabaseException $exception) {
            throw new RecordWriteFailedException($table, 'delete', $exception);
        }
    }

    public function setFlag(string $table, string $where, string $field, ?string $connectionName): int
    {
        $queryBuilder = $this->getQueryBuilder($table, $connectionName);
        try {
            $flag = $queryBuilder->createNamedParameter(1, Connection::PARAM_INT);

            return $queryBuilder->update($table)
                ->set($field, $flag, createNamedParameter: false)
                ->where($where)
                ->executeStatement();
        } catch (DatabaseException $exception) {
            throw new RecordWriteFailedException($table, 'set flag', $exception);
        }
    }

    private function getQueryBuilder(string $table, ?string $connectionName): QueryBuilder
    {
        try {
            $connection = null === $connectionName
                ? $this->connectionPool->getConnectionForTable($table)
                : $this->connectionPool->getConnectionByName($connectionName);
            $queryBuilder = $connection->createQueryBuilder();
        } catch (DatabaseException|\RuntimeException $exception) {
            throw new RecordWriteFailedException($table, 'resolve connection', $exception);
        }

        $queryBuilder->getRestrictions()->removeAll();

        return $queryBuilder;
    }
}
