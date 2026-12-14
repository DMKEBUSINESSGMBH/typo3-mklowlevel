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

use DMK\Mklowlevel\Command\DeleteFromDatabaseCommand;
use DMK\Mklowlevel\Tests\Unit\Fixture\CreatesDeletionCommand;
use DMK\Mklowlevel\Tests\Unit\Fixture\RecordingRecordWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Exception\ExceptionInterface;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Input\StringInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Tester\CommandTester;

final class DeleteFromDatabaseDeleteSetTest extends TestCase
{
    use CreatesDeletionCommand;

    private RecordingRecordWriter $writer;

    private DeleteFromDatabaseCommand $command;

    protected function setUp(): void
    {
        $this->writer = new RecordingRecordWriter(3);
        $this->command = $this->createCommand($this->writer);
        $this->configureSets(['news' => ['tx_news', 'pid = 42 AND deleted = 1']]);
    }

    #[Test]
    public function schedulerExecutesConfiguredPairWithModeAndConnection(): void
    {
        $tester = new CommandTester($this->command);
        $status = $tester->execute([
            'table' => '', 'where' => ' ', '--delete-set' => 'news', '--mode' => 'hard', '--connection' => 'Archive',
        ], ['interactive' => false]);

        $this->assertSame(0, $status);
        $this->assertSame("Affected rows: 3\n", $tester->getDisplay());
        $this->assertHardDeleteOnArchive();
    }

    #[Test]
    public function directCliExecutesConfiguredPairWithModeAndConnection(): void
    {
        $input = new ArgvInput(['typo3', '--delete-set=news', '--mode=hard', '--connection=Archive']);
        $this->assertSame(0, $this->command->run($input, new BufferedOutput()));
        $this->assertHardDeleteOnArchive();
    }

    /** @param array<string, string|null> $arguments */
    #[Test]
    #[DataProvider('invalidSchedulerInputProvider')]
    public function schedulerRejectsInvalidInputBeforeWriting(array $arguments): void
    {
        try {
            (new CommandTester($this->command))->execute($arguments, ['interactive' => false]);
            $this->fail('Invalid task must fail.');
        } catch (ExceptionInterface) {
            $this->assertSame(0, $this->writer->getWriteCount());
        }
    }

    /** @return iterable<string, array{array<string, string|null>}> */
    public static function invalidSchedulerInputProvider(): iterable
    {
        yield 'saved raw task' => [['table' => 'tx_example', 'where' => 'pid = 42', '--mode' => 'hard']];
        yield 'empty fields and missing set' => [['table' => '', 'where' => '']];
        yield 'override table' => [['--delete-set' => 'news', 'table' => 'other']];
        yield 'override predicate' => [['--delete-set' => 'news', 'where' => 'pid = 7']];
        yield 'empty set name' => [['--delete-set' => '   ']];
        yield 'missing set name' => [['--delete-set' => null]];
    }

    #[Test]
    public function indirectConsoleInputRequiresASet(): void
    {
        try {
            $this->command->run(new StringInput('tx_example "pid = 42"'), new BufferedOutput());
            $this->fail('Indirect raw input must fail.');
        } catch (ExceptionInterface) {
            $this->assertSame(0, $this->writer->getWriteCount());
        }
    }

    #[Test]
    public function savedTaskResolvesCurrentDefinitionAtEachRun(): void
    {
        $tester = new CommandTester($this->command);
        $task = ['--delete-set' => 'news'];
        $this->assertSame(0, $tester->execute($task));
        $this->assertSame('is_deleted', $this->writer->getField());
        $this->assertNull($this->writer->getConnectionName());

        $this->configureSets(['news' => ['tx_archive', 'pid = 7']]);
        $this->assertSame(0, $tester->execute($task));
        $this->assertSame('tx_archive', $this->writer->getTable());
        $this->assertSame('pid = 7', $this->writer->getWhere());

        $this->configureSets([]);
        $this->assertSame(1, $tester->execute($task));
        $this->assertStringContainsString('Delete set "news"', $tester->getDisplay());
        $this->assertSame(2, $this->writer->getWriteCount());
    }

    private function assertHardDeleteOnArchive(): void
    {
        $this->assertSame(1, $this->writer->getWriteCount());
        $this->assertSame('tx_news', $this->writer->getTable());
        $this->assertSame('pid = 42 AND deleted = 1', $this->writer->getWhere());
        $this->assertNull($this->writer->getField());
        $this->assertSame('Archive', $this->writer->getConnectionName());
    }

    /**
     * @param array<string, array{string, string}> $sets
     *
     * @SuppressWarnings("PHPMD.Superglobals")
     */
    private function configureSets(array $sets): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['mklowlevel']['deleteSets'] = $sets;
    }
}
