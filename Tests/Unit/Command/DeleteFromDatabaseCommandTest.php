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
use DMK\Mklowlevel\Console\ExceptionChainRenderer;
use DMK\Mklowlevel\Database\Exception\RecordWriteFailedException;
use DMK\Mklowlevel\Database\Service\RecordDeletionService;
use DMK\Mklowlevel\Tests\Unit\Fixture\FixedDeletionFieldProvider;
use DMK\Mklowlevel\Tests\Unit\Fixture\RecordingRecordWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Exception\ExceptionInterface;
use Symfony\Component\Console\Tester\CommandTester;

final class DeleteFromDatabaseCommandTest extends TestCase
{
    #[Test]
    public function definitionPreservesRequiredArgumentsAndNativeDefaults(): void
    {
        $command = $this->createCommand(new RecordingRecordWriter());
        $definition = $command->getDefinition();
        $this->assertSame('mklowlevel:deleteFromDatabase', $command->getName());
        $this->assertTrue($definition->getArgument('table')->isRequired());
        $this->assertTrue($definition->getArgument('where')->isRequired());
        $this->assertNull($definition->getOption('connection')->getDefault());
        $this->assertSame('soft', $definition->getOption('mode')->getDefault());
        $this->assertTrue($definition->getOption('connection')->isValueRequired());
        $this->assertTrue($definition->getOption('mode')->isValueRequired());
    }

    /** @param array<string, string|null> $arguments */
    #[Test]
    #[DataProvider('invalidInputProvider')]
    public function invalidInputFailsBeforeWriting(array $arguments): void
    {
        $writer = new RecordingRecordWriter();
        $tester = new CommandTester($this->createCommand($writer));
        try {
            $tester->execute($arguments);
            $this->fail('Invalid input must fail.');
        } catch (ExceptionInterface) {
            $this->assertSame(0, $writer->getWriteCount());
        }
    }

    /** @return iterable<string, array{array<string, string|null>}> */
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
        yield 'missing mode value' => [['table' => 'tx_example', 'where' => '1 = 1', '--mode' => null]];
        yield 'missing connection value' => [['table' => 'tx_example', 'where' => '1 = 1', '--connection' => null]];
    }

    #[Test]
    #[DataProvider('affectedRowsProvider')]
    public function completedOperationReportsAffectedRowsIncludingZero(int $affectedRows): void
    {
        $writer = new RecordingRecordWriter($affectedRows);
        $tester = new CommandTester($this->createCommand($writer));

        $this->assertSame(0, $tester->execute(['table' => 'tx_example', 'where' => 'uid = 3']));
        $this->assertSame('Affected rows: '.$affectedRows."\n", $tester->getDisplay());
        $this->assertSame('is_deleted', $writer->getField());
        $this->assertNull($writer->getConnectionName());
    }

    /** @return iterable<string, array{int}> */
    public static function affectedRowsProvider(): iterable
    {
        yield 'no matching records' => [0];
        yield 'matching records' => [7];
    }

    #[Test]
    public function preservesLiteralConnectionAndRawPredicate(): void
    {
        $writer = new RecordingRecordWriter();
        $tester = new CommandTester($this->createCommand($writer));
        $tester->execute([
            'table' => 'tx_example', 'where' => ' 1 = 1 ', '--mode' => 'hard', '--connection' => 'null',
        ]);

        $this->assertSame('null', $writer->getConnectionName());
        $this->assertSame(' 1 = 1 ', $writer->getWhere());
        $this->assertSame('tx_example', $writer->getTable());
        $this->assertNull($writer->getField());
    }

    #[Test]
    public function writeFailureIsLoggedOnceAndReturnsNonzero(): void
    {
        $exception = new RecordWriteFailedException('tx_example', 'delete', new \RuntimeException('SQL failed'));
        $writer = new RecordingRecordWriter(error: $exception);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error')
            ->with('Record deletion failed: {reason}', [
                'reason' => 'Record operation "delete" failed for table "tx_example".'
                    .' Cause: RuntimeException: SQL failed',
                'exception' => $exception,
            ]);
        $tester = new CommandTester(new DeleteFromDatabaseCommand(
            new RecordDeletionService($writer, new FixedDeletionFieldProvider()),
            $logger,
            new ExceptionChainRenderer(),
        ));

        $this->assertSame(1, $tester->execute(['table' => 'tx_example', 'where' => 'bad SQL', '--mode' => 'hard']));
        $this->assertStringContainsString('Record operation', $tester->getDisplay());
        $this->assertStringContainsString('Cause: RuntimeException: SQL failed', $tester->getDisplay());
        $this->assertStringNotContainsString('Affected rows:', $tester->getDisplay());
    }

    private function createCommand(RecordingRecordWriter $writer): DeleteFromDatabaseCommand
    {
        return new DeleteFromDatabaseCommand(
            new RecordDeletionService($writer, new FixedDeletionFieldProvider()),
            new NullLogger(),
            new ExceptionChainRenderer(),
        );
    }
}
