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

use DMK\Mklowlevel\Scheduler\Dto\FailedTask;
use DMK\Mklowlevel\Scheduler\Exception\DetectionStoreFailedException;
use DMK\Mklowlevel\Scheduler\Service\TaskFailureDetectionStoreInterface;
use Doctrine\DBAL\Exception as DatabaseException;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

final readonly class DatabaseTaskFailureDetectionStore implements TaskFailureDetectionStoreInterface
{
    private const TABLE = 'tx_scheduler_task';

    public function __construct(private ConnectionPool $connectionPool, private TaskRowMapper $mapper)
    {
    }

    public function resetMarkers(int $cutoff): void
    {
        $query = $this->getQueryBuilder();
        try {
            $query->update(self::TABLE)
                ->set(
                    'faildetected',
                    $query->createNamedParameter(0, Connection::PARAM_INT),
                    createNamedParameter: false
                )
                ->where($query->expr()->lt(
                    'faildetected',
                    $query->createNamedParameter($cutoff, Connection::PARAM_INT),
                ))
                ->executeStatement();
        } catch (DatabaseException $exception) {
            throw new DetectionStoreFailedException('reset failure markers', $exception);
        }
    }

    /** @return list<FailedTask> */
    public function findFailedTasks(): array
    {
        $query = $this->getQueryBuilder();
        try {
            /** @var list<array{uid: int|string, tasktype: string, lastexecution_failure: string}> $rows */
            $rows = $query->select('uid', 'tasktype', 'lastexecution_failure')
                ->from(self::TABLE)
                ->where(
                    $query->expr()->eq('faildetected', $query->createNamedParameter(0, Connection::PARAM_INT)),
                    $query->expr()->neq(
                        'lastexecution_failure',
                        $query->createNamedParameter('', Connection::PARAM_STR),
                    ),
                    $query->expr()->eq('disable', $query->createNamedParameter(0, Connection::PARAM_INT)),
                )
                ->executeQuery()->fetchAllAssociative();
        } catch (DatabaseException $exception) {
            throw new DetectionStoreFailedException('select failures', $exception);
        }

        return array_map($this->mapper->toFailedTask(...), $rows);
    }

    public function markNotified(array $uids, int $timestamp): void
    {
        $query = $this->getQueryBuilder();
        try {
            $query->update(self::TABLE)
                ->set(
                    'faildetected',
                    $query->createNamedParameter($timestamp, Connection::PARAM_INT),
                    createNamedParameter: false
                )
                ->where($query->expr()->in('uid', $query->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)))
                ->executeStatement();
        } catch (DatabaseException $exception) {
            throw new DetectionStoreFailedException('mark failures notified', $exception);
        }
    }

    private function getQueryBuilder(): QueryBuilder
    {
        try {
            $query = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        } catch (DatabaseException|\RuntimeException $exception) {
            throw new DetectionStoreFailedException('resolve failure connection', $exception);
        }

        $query->getRestrictions()->removeAll();

        return $query;
    }
}
