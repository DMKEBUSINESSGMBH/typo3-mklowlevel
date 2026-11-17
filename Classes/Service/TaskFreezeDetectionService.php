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

namespace DMK\Mklowlevel\Service;

use Doctrine\DBAL\ArrayParameterType;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Expression\ExpressionBuilder;

final readonly class TaskFreezeDetectionService
{
    private const TABLE = 'tx_scheduler_task';

    public function __construct(
        private ConnectionPool $connectionPool,
        private Context $context,
        private SchedulerTaskNotificationService $notificationService,
    ) {
    }

    public function execute(string $receiver, int $threshold = 90, int $rememberAfter = 3600): int
    {
        $timestamp = (int) $this->context->getPropertyFromAspect('date', 'timestamp');
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
        $this->resetMarkers($connection, $timestamp - $rememberAfter);
        $tasks = $this->findFrozenTasks($connection, $timestamp, $threshold);

        if ([] === $tasks) {
            return 0;
        }

        $this->notificationService->notify(
            $receiver,
            'mklowlevel:taskFreezeDetection - Possibly frozen Scheduler tasks',
            $tasks,
        );
        $queryBuilder = $connection->createQueryBuilder();
        $queryBuilder->update(self::TABLE)
            ->set('freezedetected', $timestamp, true, Connection::PARAM_INT)
            ->where($queryBuilder->expr()->in(
                'uid',
                $queryBuilder->createNamedParameter(array_column($tasks, 'uid'), ArrayParameterType::INTEGER),
            ))
            ->executeStatement();

        return count($tasks);
    }

    private function resetMarkers(Connection $connection, int $cutoff): void
    {
        $queryBuilder = $connection->createQueryBuilder();
        $expression = $queryBuilder->expr();
        $queryBuilder->update(self::TABLE)
            ->set('freezedetected', 0, true, Connection::PARAM_INT)
            ->where($expression->or(
                $expression->comparison(
                    $expression->length('serialized_executions'),
                    ExpressionBuilder::EQ,
                    $queryBuilder->createNamedParameter(0, Connection::PARAM_INT),
                ),
                $expression->lt(
                    'freezedetected',
                    $queryBuilder->createNamedParameter($cutoff, Connection::PARAM_INT),
                ),
            ))
            ->executeStatement();
    }

    /** @return list<array{uid: int, identifier: string, message: string}> */
    private function findFrozenTasks(Connection $connection, int $timestamp, int $threshold): array
    {
        $queryBuilder = $connection->createQueryBuilder();
        $queryBuilder->getRestrictions()->removeAll();
        $expression = $queryBuilder->expr();
        $rows = $queryBuilder->select('uid', 'tasktype', 'lastexecution_time')
            ->from(self::TABLE)
            ->where(
                $expression->comparison(
                    $expression->length('serialized_executions'),
                    ExpressionBuilder::GT,
                    $queryBuilder->createNamedParameter(0, Connection::PARAM_INT),
                ),
                $expression->eq('freezedetected', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $expression->lt(
                    'lastexecution_time',
                    $queryBuilder->createNamedParameter($timestamp - $threshold, Connection::PARAM_INT),
                ),
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $tasks = [];
        foreach ($rows as $row) {
            $identifier = trim((string) $row['tasktype']);
            $lastStart = (int) $row['lastexecution_time'];
            $tasks[] = [
                'uid' => (int) $row['uid'],
                'identifier' => '' === $identifier ? 'Unknown task' : $identifier,
                'message' => sprintf(
                    'Last start: %d; elapsed: %d seconds; threshold: %d seconds.',
                    $lastStart,
                    $timestamp - $lastStart,
                    $threshold,
                ),
            ];
        }

        return $tasks;
    }
}
