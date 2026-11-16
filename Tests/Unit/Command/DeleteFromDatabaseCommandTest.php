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

namespace DMK\Mklowlevel\Tests\Unit\Command;

use DMK\Mklowlevel\Command\DeleteFromDatabaseCommand;
use DMK\Mklowlevel\Service\DeleteFromDatabaseService;
use DMK\Mklowlevel\Tests\Unit\QueryBuilderTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

final class DeleteFromDatabaseCommandTest extends QueryBuilderTestCase
{
    private ConnectionPool&MockObject $connectionPool;

    private DeleteFromDatabaseCommand $command;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connectionPool = $this->createMock(ConnectionPool::class);
        $this->command = new DeleteFromDatabaseCommand(new DeleteFromDatabaseService(
            $this->connectionPool,
            $this->createStub(TcaSchemaFactory::class),
        ));
    }

    #[Test]
    public function definitionPreservesRequiredArgumentsAndNativeDefaults(): void
    {
        $definition = $this->command->getDefinition();
        $this->assertSame('mklowlevel:deleteFromDatabase', $this->command->getName());
        $this->assertTrue($definition->getArgument('table')->isRequired());
        $this->assertTrue($definition->getArgument('where')->isRequired());
        $this->assertNull($definition->getOption('connection')->getDefault());
        $this->assertSame('soft', $definition->getOption('mode')->getDefault());
        $this->assertTrue($definition->getOption('connection')->isValueRequired());
        $this->assertTrue($definition->getOption('mode')->isValueRequired());
    }

    /** @param array<string, string> $arguments */
    #[Test]
    #[DataProvider('invalidInputProvider')]
    public function invalidInputFailsBeforeResolvingAnyConnection(array $arguments): void
    {
        $this->connectionPool->expects($this->never())->method('getConnectionForTable');
        $this->connectionPool->expects($this->never())->method('getConnectionByName');
        $this->expectException(\Exception::class);

        (new CommandTester($this->command))->execute($arguments);
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function invalidInputProvider(): iterable
    {
        yield 'missing arguments' => [[]];
        yield 'missing predicate' => [['table' => 'tx_example']];
        yield 'blank table' => [['table' => '  ', 'where' => '1 = 1']];
        yield 'blank predicate' => [['table' => 'tx_example', 'where' => " \t "]];
        yield 'invalid mode' => [['table' => 'tx_example', 'where' => '1 = 1', '--mode' => 'remove']];
        yield 'empty mode' => [['table' => 'tx_example', 'where' => '1 = 1', '--mode' => '']];
        yield 'empty connection' => [['table' => 'tx_example', 'where' => '1 = 1', '--connection' => '']];
        yield 'blank connection' => [['table' => 'tx_example', 'where' => '1 = 1', '--connection' => '  ']];
    }

    #[Test]
    #[DataProvider('affectedRowsProvider')]
    public function completedOperationReportsAffectedRowsIncludingZero(int $affectedRows): void
    {
        $connection = $this->prepareStatement();
        $connection->method('executeStatement')->willReturn($affectedRows);
        $tester = new CommandTester($this->command);

        $this->assertSame(0, $tester->execute(['table' => 'tx_example', 'where' => 'uid = 3', '--mode' => 'hard']));
        $this->assertStringContainsString('Affected rows: '.$affectedRows, $tester->getDisplay());
    }

    /** @return iterable<string, array{int}> */
    public static function affectedRowsProvider(): iterable
    {
        yield 'no matching records' => [0];
        yield 'matching records' => [7];
    }

    #[Test]
    public function applicationReportsDatabaseFailureWithNonzeroExit(): void
    {
        $this->prepareStatement()->method('executeStatement')
            ->willThrowException(new \RuntimeException('Invalid SQL condition'));
        $application = new Application();
        $application->setAutoExit(false);
        $application->addCommand($this->command);

        $tester = new ApplicationTester($application);

        $this->assertNotSame(0, $tester->run([
            'command' => 'mklowlevel:deleteFromDatabase',
            'table' => 'tx_example', 'where' => 'broken SQL', '--mode' => 'hard',
        ]));
        $this->assertStringContainsString('Invalid SQL condition', $tester->getDisplay());
        $this->assertStringNotContainsString('Affected rows:', $tester->getDisplay());
    }

    private function prepareStatement(): Connection&MockObject
    {
        $connection = $this->createConnection();
        $this->connectionPool->method('getConnectionForTable')->willReturn($connection);

        return $connection;
    }
}
