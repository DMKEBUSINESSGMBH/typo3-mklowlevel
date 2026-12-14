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

namespace DMK\Mklowlevel\Tests\Unit\Command;

use DMK\Mklowlevel\Database\Exception\RecordWriteFailedException;
use DMK\Mklowlevel\Tests\Unit\Fixture\CreatesDeletionCommand;
use DMK\Mklowlevel\Tests\Unit\Fixture\RecordingRecordWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Exception\ExceptionInterface;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\BufferedOutput;

final class DeleteFromDatabaseCommandTest extends TestCase
{
    use CreatesDeletionCommand;

    #[Test]
    public function definitionExposesOptionalArgumentsAndNativeDefaults(): void
    {
        $command = $this->createCommand(new RecordingRecordWriter());
        $definition = $command->getDefinition();
        $this->assertSame('mklowlevel:deleteFromDatabase', $command->getName());
        $this->assertFalse($definition->getArgument('table')->isRequired());
        $this->assertFalse($definition->getArgument('where')->isRequired());
        $this->assertStringContainsString('CLI only', $definition->getArgument('table')->getDescription());
        $this->assertStringContainsString('CLI only', $definition->getArgument('where')->getDescription());
        $this->assertNull($definition->getOption('delete-set')->getDefault());
        $this->assertTrue($definition->getOption('delete-set')->isValueRequired());
        $this->assertNull($definition->getOption('connection')->getDefault());
        $this->assertSame('soft', $definition->getOption('mode')->getDefault());
        $this->assertTrue($definition->getOption('connection')->isValueRequired());
        $this->assertTrue($definition->getOption('mode')->isValueRequired());
    }

    /** @param list<string> $arguments */
    #[Test]
    #[DataProvider('invalidInputProvider')]
    public function invalidInputFailsBeforeWriting(array $arguments): void
    {
        $writer = new RecordingRecordWriter();
        try {
            $this->createCommand($writer)->run(new ArgvInput(['typo3', ...$arguments]), new BufferedOutput());
            $this->fail('Invalid input must fail.');
        } catch (ExceptionInterface) {
            $this->assertSame(0, $writer->getWriteCount());
        }
    }

    /** @return iterable<string, array{list<string>}> */
    public static function invalidInputProvider(): iterable
    {
        yield 'missing arguments' => [[]];
        yield 'missing predicate' => [['tx_example']];
        yield 'blank table' => [['  ', '1 = 1']];
        yield 'blank predicate' => [['tx_example', " \t "]];
        yield 'invalid mode' => [['tx_example', '1 = 1', '--mode=remove']];
        yield 'empty mode' => [['tx_example', '1 = 1', '--mode=']];
        yield 'empty connection' => [['tx_example', '1 = 1', '--connection=']];
        yield 'blank connection' => [['tx_example', '1 = 1', '--connection=  ']];
        yield 'missing mode value' => [['tx_example', '1 = 1', '--mode']];
        yield 'missing connection value' => [['tx_example', '1 = 1', '--connection']];
        yield 'set with table' => [['tx_example', '--delete-set=news']];
        yield 'set with where' => [['', 'pid = 42', '--delete-set=news']];
        yield 'empty set name with positional pair' => [['tx_example', '1 = 1', '--delete-set=']];
        yield 'missing set name' => [['--delete-set']];
    }

    #[Test]
    #[DataProvider('affectedRowsProvider')]
    public function completedOperationReportsAffectedRowsIncludingZero(int $affectedRows): void
    {
        $writer = new RecordingRecordWriter($affectedRows);
        $output = new BufferedOutput();
        $input = new ArgvInput(['typo3', 'tx_example', 'uid = 3']);

        $this->assertSame(0, $this->createCommand($writer)->run($input, $output));
        $this->assertSame('Affected rows: '.$affectedRows."\n", $output->fetch());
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
        $input = new ArgvInput(['typo3', 'tx_example', ' 1 = 1 ', '--mode=hard', '--connection=null']);
        $input->setInteractive(false);
        $this->assertSame(0, $this->createCommand($writer)->run($input, new BufferedOutput()));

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
        $command = $this->createCommand($writer, $logger);
        $output = new BufferedOutput();
        $this->assertSame(1, $command->run(new ArgvInput(['typo3', 'tx_example', 'bad SQL', '--mode=hard']), $output));
        $display = $output->fetch();
        $this->assertStringContainsString('Record operation', $display);
        $this->assertStringContainsString('Cause: RuntimeException: SQL failed', $display);
        $this->assertStringNotContainsString('Affected rows:', $display);
    }
}
