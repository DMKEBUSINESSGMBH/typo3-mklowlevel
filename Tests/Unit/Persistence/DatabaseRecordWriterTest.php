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

use DMK\Mklowlevel\Database\Exception\RecordWriteFailedException;
use DMK\Mklowlevel\Persistence\DatabaseRecordWriter;
use Doctrine\DBAL\Exception\InvalidArgumentException as DatabaseException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\QueryRestrictionContainerInterface;

final class DatabaseRecordWriterTest extends TestCase
{
    private ConnectionPool&MockObject $pool;

    private Connection&MockObject $connection;

    private QueryBuilder&MockObject $query;

    private DatabaseRecordWriter $writer;

    protected function setUp(): void
    {
        $this->pool = $this->createMock(ConnectionPool::class);
        $this->connection = $this->createMock(Connection::class);
        $this->query = $this->createMock(QueryBuilder::class);
        $this->connection->method('createQueryBuilder')->willReturn($this->query);
        $this->writer = new DatabaseRecordWriter($this->pool);
    }

    #[Test]
    #[DataProvider('predicateProvider')]
    public function deletesWithMappedConnectionAndVerbatimPredicate(string $where): void
    {
        $this->pool->expects($this->once())->method('getConnectionForTable')->with('tx_example')
            ->willReturn($this->connection);
        $this->pool->expects($this->never())->method('getConnectionByName');
        $this->expectDelete($where);

        $this->assertSame(4, $this->writer->deleteRecords('tx_example', $where, null));
    }

    /** @return iterable<string, array{string}> */
    public static function predicateProvider(): iterable
    {
        yield 'all rows' => ['1 = 1'];
        yield 'hidden and deleted rows' => [' (pid = 42 OR hidden = 1) AND deleted = 1 '];
    }

    #[Test]
    #[DataProvider('connectionProvider')]
    public function explicitConnectionHasNoFallback(string $connection): void
    {
        $this->pool->expects($this->once())->method('getConnectionByName')->with($connection)
            ->willReturn($this->connection);
        $this->pool->expects($this->never())->method('getConnectionForTable');
        $this->expectDelete('1 = 1');

        $this->assertSame(4, $this->writer->deleteRecords('tx_example', '1 = 1', $connection));
    }

    /** @return iterable<string, array{string}> */
    public static function connectionProvider(): iterable
    {
        yield 'override' => ['Reporting'];
        yield 'literal null' => ['null'];
    }

    #[Test]
    public function setsConfiguredFlagWithTypedNamedParameter(): void
    {
        $this->pool->method('getConnectionForTable')->willReturn($this->connection);
        $this->expectUnrestrictedStatement();
        $this->query->expects($this->once())->method('createNamedParameter')
            ->with(1, Connection::PARAM_INT)->willReturn(':flag');
        $this->query->expects($this->once())->method('update')->with('tx_example')->willReturnSelf();
        $this->query->expects($this->once())->method('set')->with('is_inactive', ':flag', false)->willReturnSelf();
        $this->query->expects($this->once())->method('where')->with('pid = 42')->willReturnSelf();
        $this->query->expects($this->once())->method('executeStatement')->willReturn(3);

        $this->assertSame(3, $this->writer->setFlag('tx_example', 'pid = 42', 'is_inactive', null));
    }

    #[Test]
    public function connectionErrorKeepsCauseWithoutFallback(): void
    {
        $cause = new \RuntimeException('Connection unavailable');
        $this->pool->method('getConnectionByName')->with('Unknown')->willThrowException($cause);
        $this->pool->expects($this->never())->method('getConnectionForTable');
        $this->query->expects($this->never())->method('executeStatement');
        try {
            $this->writer->deleteRecords('tx_example', 'secret SQL', 'Unknown');
            $this->fail('Connection must fail.');
        } catch (RecordWriteFailedException $exception) {
            $this->assertSame($cause, $exception->getPrevious());
            $this->assertStringNotContainsString('secret SQL', $exception->getMessage());
        }
    }

    #[Test]
    public function databaseErrorKeepsCause(): void
    {
        $cause = new DatabaseException('Invalid SQL');
        $this->pool->method('getConnectionForTable')->willReturn($this->connection);
        $this->expectUnrestrictedStatement();
        $this->query->method('delete')->willReturnSelf();
        $this->query->method('where')->willReturnSelf();
        $this->query->method('executeStatement')->willThrowException($cause);
        try {
            $this->writer->deleteRecords('tx_example', 'broken SQL', null);
            $this->fail('Statement must fail.');
        } catch (RecordWriteFailedException $exception) {
            $this->assertSame($cause, $exception->getPrevious());
        }
    }

    private function expectDelete(string $where): void
    {
        $this->expectUnrestrictedStatement();
        $this->query->expects($this->once())->method('delete')->with('tx_example')->willReturnSelf();
        $this->query->expects($this->once())->method('where')->with($where)->willReturnSelf();
        $this->query->expects($this->once())->method('executeStatement')->willReturn(4);
        $this->query->expects($this->never())->method('createNamedParameter');
    }

    private function expectUnrestrictedStatement(): void
    {
        $restrictions = $this->createMock(QueryRestrictionContainerInterface::class);
        $restrictions->expects($this->once())->method('removeAll')->willReturnSelf();
        $this->query->method('getRestrictions')->willReturn($restrictions);
        $this->query->expects($this->never())->method('executeQuery');
    }
}
