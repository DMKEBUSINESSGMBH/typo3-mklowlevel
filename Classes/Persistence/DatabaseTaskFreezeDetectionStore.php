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

use DMK\Mklowlevel\Scheduler\Dto\RunningTask;
use DMK\Mklowlevel\Scheduler\Exception\DetectionStoreFailedException;
use DMK\Mklowlevel\Scheduler\Service\TaskFreezeDetectionStoreInterface;
use Doctrine\DBAL\Exception as DatabaseException;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Expression\ExpressionBuilder;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

final readonly class DatabaseTaskFreezeDetectionStore implements TaskFreezeDetectionStoreInterface
{
    private const TABLE = 'tx_scheduler_task';

    public function __construct(private ConnectionPool $connectionPool, private TaskRowMapper $mapper)
    {
    }

    public function resetMarkers(int $cutoff): void
    {
        $query = $this->getQueryBuilder();
        try {
            $expression = $query->expr();
            $zero = $query->createNamedParameter(0, Connection::PARAM_INT);
            $query->update(self::TABLE)
                ->set('freezedetected', $zero, createNamedParameter: false)
                ->where($expression->or(
                    $expression->comparison($expression->length('serialized_executions'), ExpressionBuilder::EQ, $zero),
                    $expression->lt('freezedetected', $query->createNamedParameter($cutoff, Connection::PARAM_INT)),
                ))
                ->executeStatement();
        } catch (DatabaseException $exception) {
            throw new DetectionStoreFailedException('reset freeze markers', $exception);
        }
    }

    /** @return list<RunningTask> */
    public function findFrozenTasks(int $cutoff): array
    {
        $query = $this->getQueryBuilder();
        try {
            $expression = $query->expr();
            $zero = $query->createNamedParameter(0, Connection::PARAM_INT);
            /** @var list<array{uid: int|string, tasktype: string, lastexecution_time: int|string}> $rows */
            $rows = $query->select('uid', 'tasktype', 'lastexecution_time')
                ->from(self::TABLE)
                ->where(
                    $expression->comparison($expression->length('serialized_executions'), ExpressionBuilder::GT, $zero),
                    $expression->eq('freezedetected', $zero),
                    $expression->lt('lastexecution_time', $query->createNamedParameter($cutoff, Connection::PARAM_INT)),
                )
                ->executeQuery()->fetchAllAssociative();
        } catch (DatabaseException $exception) {
            throw new DetectionStoreFailedException('select freezes', $exception);
        }

        return array_map($this->mapper->toRunningTask(...), $rows);
    }

    public function markNotified(array $uids, int $timestamp): void
    {
        $query = $this->getQueryBuilder();
        try {
            $query->update(self::TABLE)
                ->set(
                    'freezedetected',
                    $query->createNamedParameter($timestamp, Connection::PARAM_INT),
                    createNamedParameter: false
                )
                ->where($query->expr()->in('uid', $query->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)))
                ->executeStatement();
        } catch (DatabaseException $exception) {
            throw new DetectionStoreFailedException('mark freezes notified', $exception);
        }
    }

    private function getQueryBuilder(): QueryBuilder
    {
        try {
            $query = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        } catch (DatabaseException|\RuntimeException $exception) {
            throw new DetectionStoreFailedException('resolve freeze connection', $exception);
        }

        $query->getRestrictions()->removeAll();

        return $query;
    }
}
