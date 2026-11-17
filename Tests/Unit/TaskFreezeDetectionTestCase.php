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

namespace DMK\Mklowlevel\Tests\Unit;

use DMK\Mklowlevel\Service\SchedulerTaskNotificationService;
use DMK\Mklowlevel\Service\TaskFreezeDetectionService;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Result;
use PHPUnit\Framework\MockObject\MockObject;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Expression\ExpressionBuilder;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\EmptyRestrictionContainer;
use TYPO3\CMS\Core\Database\Query\Restriction\QueryRestrictionInterface;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

abstract class TaskFreezeDetectionTestCase extends UnitTestCase
{
    protected Connection&MockObject $connection;

    protected ConnectionPool&MockObject $connectionPool;

    protected MailerInterface&MockObject $mailer;

    protected Context&MockObject $context;

    /** @var list<array{sql: string, params: array<mixed>}> */
    protected array $statements = [];

    /** @var list<string> */
    protected array $events = [];

    /** @var array{sql: string, params: array<mixed>} */
    protected array $selection = ['sql' => '', 'params' => []];

    /** @param list<array{uid: int, tasktype: string|null, lastexecution_time: int}> $rows */
    protected function createDetectionService(array $rows = []): TaskFreezeDetectionService
    {
        $this->mailer = $this->createMock(MailerInterface::class);
        $this->connection = $this->createMock(Connection::class);
        $this->connectionPool = $this->createMock(ConnectionPool::class);
        $this->connectionPool->method('getConnectionForTable')->willReturn($this->connection);
        $platform = new PostgreSQLPlatform();
        $this->connection->method('quoteIdentifier')->willReturnCallback($platform->quoteIdentifier(...));
        $this->connection->method('getDatabasePlatform')->willReturn($platform);
        $this->connection->method('getExpressionBuilder')->willReturn(new ExpressionBuilder($this->connection));
        $this->connection->method('createQueryBuilder')->willReturnCallback(function (): QueryBuilder {
            $restriction = $this->createMock(QueryRestrictionInterface::class);
            $restriction->expects($this->never())->method('buildExpression');
            $restrictions = new EmptyRestrictionContainer();
            $restrictions->add($restriction);

            return new QueryBuilder(
                $this->connection,
                $restrictions,
                additionalRestrictions: [],
            );
        });
        $this->connection->method('executeStatement')->willReturnCallback(
            function (string $statement, array $params): int {
                $this->statements[] = ['sql' => $statement, 'params' => $params];
                $this->events[] = 1 === count($this->statements) ? 'reset' : 'mark';

                return 1;
            }
        );
        $result = $this->createStub(Result::class);
        $result->method('fetchAllAssociative')->willReturn($rows);
        $this->connection->method('executeQuery')->willReturnCallback(
            function (string $statement, array $params) use ($result): Result {
                $this->selection = ['sql' => $statement, 'params' => $params];
                $this->events[] = 'select';

                return $result;
            }
        );
        $this->context = $this->createMock(Context::class);
        $this->context->method('getPropertyFromAspect')->with('date', 'timestamp')->willReturn(1700000000);

        return new TaskFreezeDetectionService(
            $this->connectionPool,
            $this->context,
            new SchedulerTaskNotificationService($this->mailer),
        );
    }
}
