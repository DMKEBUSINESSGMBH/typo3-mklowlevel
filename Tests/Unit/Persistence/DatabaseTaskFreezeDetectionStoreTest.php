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

namespace DMK\Mklowlevel\Tests\Unit\Persistence;

use DMK\Mklowlevel\Persistence\DatabaseTaskFreezeDetectionStore;
use DMK\Mklowlevel\Persistence\StoredFailureDecoder;
use DMK\Mklowlevel\Persistence\TaskRowMapper;
use DMK\Mklowlevel\Scheduler\Exception\DetectionStoreFailedException;
use Doctrine\DBAL\Exception\InvalidArgumentException as DatabaseException;
use Doctrine\DBAL\Result;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Expression\CompositeExpression;
use TYPO3\CMS\Core\Database\Query\Expression\ExpressionBuilder;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\QueryRestrictionContainerInterface;

final class DatabaseTaskFreezeDetectionStoreTest extends TestCase
{
    private ConnectionPool&MockObject $pool;

    private QueryBuilder&MockObject $query;

    private ExpressionBuilder&MockObject $expression;

    private DatabaseTaskFreezeDetectionStore $store;

    protected function setUp(): void
    {
        $this->pool = $this->createMock(ConnectionPool::class);
        $this->query = $this->createMock(QueryBuilder::class);
        $this->expression = $this->createMock(ExpressionBuilder::class);
        $this->query->method('expr')->willReturn($this->expression);
        $this->store = new DatabaseTaskFreezeDetectionStore($this->pool, new TaskRowMapper(new StoredFailureDecoder()));
    }

    #[Test]
    public function resetUsesStoppedTasksOrStrictReminderCutoff(): void
    {
        $this->expectMappedQuery();
        $this->query->expects($this->exactly(2))->method('createNamedParameter')->willReturnMap([
            [0, Connection::PARAM_INT, null, ':zero'], [1699996400, Connection::PARAM_INT, null, ':cutoff'],
        ]);
        $this->expression->expects($this->once())->method('length')
            ->with('serialized_executions')->willReturn('length');
        $this->expression->expects($this->once())->method('comparison')
            ->with('length', ExpressionBuilder::EQ, ':zero')->willReturn('stopped');
        $this->expression->expects($this->once())->method('lt')
            ->with('freezedetected', ':cutoff')->willReturn('expired');
        $condition = CompositeExpression::or('stopped', 'expired');
        $this->expression->expects($this->once())->method('or')->with('stopped', 'expired')->willReturn($condition);
        $this->query->expects($this->once())->method('update')->with('tx_scheduler_task')->willReturnSelf();
        $this->query->expects($this->once())->method('set')->with('freezedetected', ':zero', false)->willReturnSelf();
        $this->query->expects($this->once())->method('where')->with($condition)->willReturnSelf();
        $this->query->expects($this->once())->method('executeStatement')->willReturn(3);
        $this->query->expects($this->never())->method('executeQuery');

        $this->store->resetMarkers(1699996400);
    }

    #[Test]
    public function selectionUsesLatestStartAndIncludesDisabledTasks(): void
    {
        $this->expectMappedQuery();
        $this->query->expects($this->exactly(2))->method('createNamedParameter')->willReturnMap([
            [0, Connection::PARAM_INT, null, ':zero'], [1699999910, Connection::PARAM_INT, null, ':cutoff'],
        ]);
        $this->expression->expects($this->once())->method('length')
            ->with('serialized_executions')->willReturn('length');
        $this->expression->expects($this->once())->method('comparison')
            ->with('length', ExpressionBuilder::GT, ':zero')->willReturn('running');
        $this->expression->expects($this->once())->method('eq')
            ->with('freezedetected', ':zero')->willReturn('unnotified');
        $this->expression->expects($this->once())->method('lt')
            ->with('lastexecution_time', ':cutoff')->willReturn('old');
        $this->query->expects($this->once())->method('select')
            ->with('uid', 'tasktype', 'lastexecution_time')->willReturnSelf();
        $this->query->expects($this->once())->method('from')->with('tx_scheduler_task')->willReturnSelf();
        $this->query->expects($this->once())->method('where')->with('running', 'unnotified', 'old')->willReturnSelf();
        $this->query->expects($this->never())->method('andWhere');
        $this->query->expects($this->never())->method('executeStatement');
        $result = $this->createStub(Result::class);
        $result->method('fetchAllAssociative')->willReturn([
            ['uid' => '7', 'tasktype' => ' example:import ', 'lastexecution_time' => '1699999909'],
        ]);
        $this->query->expects($this->once())->method('executeQuery')->willReturn($result);

        $tasks = $this->store->findFrozenTasks(1699999910);

        $this->assertCount(1, $tasks);
        $this->assertSame(7, $tasks[0]->getUid());
        $this->assertSame('example:import', $tasks[0]->getIdentifier());
        $this->assertSame(1699999909, $tasks[0]->getLastStart());
    }

    #[Test]
    public function markingUpdatesOnlyGivenUidsWithTypedTimestamp(): void
    {
        $this->expectMappedQuery();
        $this->query->expects($this->exactly(2))->method('createNamedParameter')->willReturnMap([
            [1700000000, Connection::PARAM_INT, null, ':timestamp'],
            [[7, 9], Connection::PARAM_INT_ARRAY, null, ':uids'],
        ]);
        $this->expression->expects($this->once())->method('in')->with('uid', ':uids')->willReturn('selected');
        $this->query->expects($this->once())->method('update')->with('tx_scheduler_task')->willReturnSelf();
        $this->query->expects($this->once())->method('set')
            ->with('freezedetected', ':timestamp', false)->willReturnSelf();
        $this->query->expects($this->once())->method('where')->with('selected')->willReturnSelf();
        $this->query->expects($this->once())->method('executeStatement')->willReturn(2);
        $this->query->expects($this->never())->method('executeQuery');

        $this->store->markNotified([7, 9], 1700000000);
    }

    #[Test]
    public function connectionFailureRetainsCause(): void
    {
        $cause = new \RuntimeException('Unavailable connection');
        $this->pool->method('getQueryBuilderForTable')->willThrowException($cause);
        try {
            $this->store->findFrozenTasks(1699999910);
            $this->fail('Connection must fail.');
        } catch (DetectionStoreFailedException $exception) {
            $this->assertSame($cause, $exception->getPrevious());
        }
    }

    #[Test]
    public function selectionFailureRetainsCause(): void
    {
        $this->expectMappedQuery();
        $cause = new DatabaseException('Database unavailable');
        $this->query->method('select')->willReturnSelf();
        $this->query->method('from')->willReturnSelf();
        $this->query->method('where')->willReturnSelf();
        $this->query->method('executeQuery')->willThrowException($cause);
        try {
            $this->store->findFrozenTasks(1699999910);
            $this->fail('Selection must fail.');
        } catch (DetectionStoreFailedException $exception) {
            $this->assertSame($cause, $exception->getPrevious());
        }
    }

    #[Test]
    public function resetFailureRetainsCause(): void
    {
        $this->assertStatementFailure(fn () => $this->store->resetMarkers(1699996400));
    }

    #[Test]
    public function markingFailureRetainsCause(): void
    {
        $this->assertStatementFailure(fn () => $this->store->markNotified([7], 1700000000));
    }

    /** @param callable(): void $operation */
    private function assertStatementFailure(callable $operation): void
    {
        $this->expectMappedQuery();
        $cause = new DatabaseException('Database unavailable');
        $this->query->method('update')->willReturnSelf();
        $this->query->method('set')->willReturnSelf();
        $this->query->method('where')->willReturnSelf();
        $this->query->method('executeStatement')->willThrowException($cause);
        try {
            $operation();
            $this->fail('Statement must fail.');
        } catch (DetectionStoreFailedException $exception) {
            $this->assertSame($cause, $exception->getPrevious());
        }
    }

    private function expectMappedQuery(): void
    {
        $this->pool->expects($this->once())->method('getQueryBuilderForTable')
            ->with('tx_scheduler_task')->willReturn($this->query);
        $restrictions = $this->createMock(QueryRestrictionContainerInterface::class);
        $restrictions->expects($this->once())->method('removeAll')->willReturnSelf();
        $this->query->method('getRestrictions')->willReturn($restrictions);
    }
}
