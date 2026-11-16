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

namespace DMK\Mklowlevel\Tests\Unit\Service;

use DMK\Mklowlevel\Enum\DeleteMode;
use DMK\Mklowlevel\Service\DeleteFromDatabaseService;
use DMK\Mklowlevel\Tests\Unit\QueryBuilderTestCase;
use Doctrine\DBAL\ParameterType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Schema\Field\CheckboxFieldType;
use TYPO3\CMS\Core\Schema\Field\FieldCollection;
use TYPO3\CMS\Core\Schema\TcaSchema;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

final class DeleteFromDatabaseServiceTest extends QueryBuilderTestCase
{
    #[Test]
    #[DataProvider('connectionNameProvider')]
    public function hardDeletionUsesSelectedConnectionWithoutTca(?string $connectionName): void
    {
        $connection = $this->createConnection();
        $connection->expects($this->once())->method('executeStatement')
            ->with('DELETE FROM "tx_without_tca" WHERE 1 = 1', [], [])
            ->willReturn(4);
        $connectionPool = $this->createMock(ConnectionPool::class);
        $connectionPool->expects($this->never())->method('getQueryBuilderForTable');
        if (null === $connectionName) {
            $connectionPool->expects($this->once())->method('getConnectionForTable')
                ->with('tx_without_tca')->willReturn($connection);
            $connectionPool->expects($this->never())->method('getConnectionByName');
        }

        if (null !== $connectionName) {
            $connectionPool->expects($this->once())->method('getConnectionByName')
                ->with($connectionName)->willReturn($connection);
            $connectionPool->expects($this->never())->method('getConnectionForTable');
        }

        $schemaFactory = $this->createMock(TcaSchemaFactory::class);
        $schemaFactory->expects($this->never())->method('has');
        $schemaFactory->expects($this->never())->method('get');
        $service = new DeleteFromDatabaseService($connectionPool, $schemaFactory);

        $this->assertSame(4, $service->execute('tx_without_tca', '1 = 1', $connectionName, DeleteMode::Hard));
    }

    /** @return iterable<string, array{?string}> */
    public static function connectionNameProvider(): iterable
    {
        yield 'table mapping' => [null];
        yield 'explicit override' => ['Reporting'];
        yield 'literal null name' => ['null'];
    }

    #[Test]
    public function unknownExplicitConnectionFailsWithoutFallback(): void
    {
        $connectionPool = $this->createMock(ConnectionPool::class);
        $connectionPool->expects($this->once())->method('getConnectionByName')
            ->with('Unknown')->willThrowException(new \RuntimeException('Connection Unknown is not configured'));
        $connectionPool->expects($this->never())->method('getConnectionForTable');
        $connectionPool->expects($this->never())->method('getQueryBuilderForTable');
        $service = new DeleteFromDatabaseService($connectionPool, $this->createStub(TcaSchemaFactory::class));
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Connection Unknown');

        $service->execute('tx_example', '1 = 1', 'Unknown', DeleteMode::Hard);
    }

    #[Test]
    #[DataProvider('updateModeProvider')]
    public function updatesConfiguredFlagWithIntegerOneAndUnmodifiedPredicate(DeleteMode $mode, string $fieldName): void
    {
        $where = ' (pid = 42 OR hidden = 1) AND deleted = 1 ';
        $connection = $this->createConnection();
        $connection->expects($this->once())->method('executeStatement')->with(
            'UPDATE "tx_example" SET "'.$fieldName.'" = :dcValue1 WHERE '.$where,
            ['dcValue1' => 1],
            ['dcValue1' => ParameterType::INTEGER],
        )->willReturn(3);
        $connectionPool = $this->createMock(ConnectionPool::class);
        $connectionPool->expects($this->once())->method('getConnectionByName')
            ->with('Reporting')->willReturn($connection);
        $connectionPool->expects($this->never())->method('getConnectionForTable');
        $connectionPool->expects($this->never())->method('getQueryBuilderForTable');
        $schemaFactory = $this->createStub(TcaSchemaFactory::class);
        $schemaFactory->method('has')->willReturn(true);
        $schemaFactory->method('get')->willReturn(new TcaSchema('tx_example', new FieldCollection([
            'is_inactive' => new CheckboxFieldType('is_inactive', []),
        ]), ['enablecolumns' => ['disabled' => 'is_inactive'], 'delete' => 'is_deleted']));
        $service = new DeleteFromDatabaseService($connectionPool, $schemaFactory);

        $this->assertSame(3, $service->execute('tx_example', $where, 'Reporting', $mode));
    }

    /** @return iterable<string, array{DeleteMode, string}> */
    public static function updateModeProvider(): iterable
    {
        yield 'disable uses custom disabled field' => [DeleteMode::Disable, 'is_inactive'];
        yield 'soft uses custom deletion field' => [DeleteMode::Soft, 'is_deleted'];
    }

    #[Test]
    #[DataProvider('unusableSchemaProvider')]
    public function unusableTcaFailsBeforeExecutingSql(
        DeleteMode $mode,
        ?TcaSchema $schema,
        string $configuration,
    ): void {
        $connection = $this->createConnection();
        $connection->expects($this->never())->method('executeStatement');
        $connectionPool = $this->createStub(ConnectionPool::class);
        $connectionPool->method('getConnectionForTable')->willReturn($connection);
        $schemaFactory = $this->createStub(TcaSchemaFactory::class);
        $schemaFactory->method('has')->willReturn($schema instanceof TcaSchema);
        if ($schema instanceof TcaSchema) {
            $schemaFactory->method('get')->willReturn($schema);
        }

        $service = new DeleteFromDatabaseService($connectionPool, $schemaFactory);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Table "tx_example" requires usable TCA '.$configuration.' configuration.');

        $service->execute('tx_example', 'pid = 42', mode: $mode);
    }

    /** @return iterable<string, array{DeleteMode, ?TcaSchema, string}> */
    public static function unusableSchemaProvider(): iterable
    {
        foreach ([DeleteMode::Disable, DeleteMode::Soft] as $mode) {
            $configuration = DeleteMode::Disable === $mode ? 'ctrl.enablecolumns.disabled' : 'ctrl.delete';
            yield $mode->value.' without table TCA' => [$mode, null, $configuration];
            yield $mode->value.' without flag' => [
                $mode, new TcaSchema('tx_example', new FieldCollection([]), []), $configuration,
            ];
            foreach (['', '  '] as $fieldName) {
                $settings = DeleteMode::Disable === $mode
                    ? ['enablecolumns' => ['disabled' => $fieldName]]
                    : ['delete' => $fieldName];
                yield $mode->value.' with blank flag "'.$fieldName.'"' => [
                    $mode, new TcaSchema('tx_example', new FieldCollection([]), $settings), $configuration,
                ];
            }
        }

        yield 'disabled field absent from columns' => [
            DeleteMode::Disable,
            new TcaSchema('tx_example', new FieldCollection([]), ['enablecolumns' => ['disabled' => 'missing']]),
            'ctrl.enablecolumns.disabled',
        ];
    }
}
