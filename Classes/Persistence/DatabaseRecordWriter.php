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
