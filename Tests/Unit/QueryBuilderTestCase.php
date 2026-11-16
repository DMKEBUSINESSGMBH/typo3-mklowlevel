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

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use PHPUnit\Framework\MockObject\MockObject;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\Query\ConcreteQueryBuilder;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\QueryRestrictionContainerInterface;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

abstract class QueryBuilderTestCase extends UnitTestCase
{
    /** Build real SQL on a connection double without opening a database. */
    protected function createConnection(): Connection&MockObject
    {
        $connection = $this->createMock(Connection::class);
        $platform = new PostgreSQLPlatform();
        $connection->method('quoteIdentifier')->willReturnCallback($platform->quoteIdentifier(...));
        $connection->method('getDatabasePlatform')->willReturn($platform);
        $restrictions = $this->createMock(QueryRestrictionContainerInterface::class);
        $restrictions->expects($this->never())->method('buildExpression');
        $connection->method('createQueryBuilder')->willReturn(new QueryBuilder(
            $connection,
            $restrictions,
            new ConcreteQueryBuilder($connection),
            [],
        ));

        return $connection;
    }
}
