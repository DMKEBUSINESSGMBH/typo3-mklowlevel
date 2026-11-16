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

final readonly class TaskFailDetectionService
{
    private const TABLE = 'tx_scheduler_task';

    public function __construct(
        private ConnectionPool $connectionPool,
        private Context $context,
        private SchedulerTaskNotificationService $notificationService,
    ) {
    }

    public function execute(string $receiver, int $rememberAfter = 3600): int
    {
        $timestamp = (int) $this->context->getPropertyFromAspect('date', 'timestamp');
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
        $this->resetExpiredMarkers($connection, $timestamp - $rememberAfter);
        $tasks = $this->findFailedTasks($connection);

        if ([] === $tasks) {
            return 0;
        }

        $this->notificationService->notify(
            $receiver,
            'mklowlevel:taskFailDetection - Failed Scheduler tasks',
            $tasks,
        );
        $queryBuilder = $connection->createQueryBuilder();
        $queryBuilder->update(self::TABLE)
            ->set('faildetected', $timestamp, true, Connection::PARAM_INT)
            ->where($queryBuilder->expr()->in(
                'uid',
                $queryBuilder->createNamedParameter(array_column($tasks, 'uid'), ArrayParameterType::INTEGER),
            ))
            ->executeStatement();

        return count($tasks);
    }

    private function resetExpiredMarkers(Connection $connection, int $cutoff): void
    {
        $queryBuilder = $connection->createQueryBuilder();
        $queryBuilder->update(self::TABLE)
            ->set('faildetected', 0, true, Connection::PARAM_INT)
            ->where($queryBuilder->expr()->lt(
                'faildetected',
                $queryBuilder->createNamedParameter($cutoff, Connection::PARAM_INT),
            ))
            ->executeStatement();
    }

    /** @return list<array{uid: int, identifier: string, message: string}> */
    private function findFailedTasks(Connection $connection): array
    {
        $queryBuilder = $connection->createQueryBuilder();
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder->select('uid', 'tasktype', 'lastexecution_failure')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq(
                    'faildetected',
                    $queryBuilder->createNamedParameter(0, Connection::PARAM_INT),
                ),
                $queryBuilder->expr()->neq('lastexecution_failure', $queryBuilder->createNamedParameter('')),
                $queryBuilder->expr()->eq('disable', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $tasks = [];
        foreach ($rows as $row) {
            $identifier = trim((string) $row['tasktype']);
            $tasks[] = [
                'uid' => (int) $row['uid'],
                'identifier' => '' === $identifier ? 'Unknown task' : $identifier,
                'message' => $this->extractErrorMessage((string) $row['lastexecution_failure']),
            ];
        }

        return $tasks;
    }

    private function extractErrorMessage(string $failure): string
    {
        $details = json_decode($failure, true);
        if (!is_array($details)) {
            $details = @unserialize($failure, ['allowed_classes' => false]);
        }

        if (is_array($details) && is_string($details['message'] ?? null) && '' !== trim($details['message'])) {
            return $details['message'];
        }

        return $failure;
    }
}
