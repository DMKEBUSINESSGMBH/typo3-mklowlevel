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

namespace DMK\Mklowlevel\Tests\Unit\Database\Service;

use DMK\Mklowlevel\Database\Dto\DeletionRequest;
use DMK\Mklowlevel\Database\Enum\DeleteMode;
use DMK\Mklowlevel\Database\Exception\DeletionFieldUnavailableException;
use DMK\Mklowlevel\Database\Exception\RecordWriteFailedException;
use DMK\Mklowlevel\Database\Service\RecordDeletionService;
use DMK\Mklowlevel\Tests\Unit\Fixture\FixedDeletionFieldProvider;
use DMK\Mklowlevel\Tests\Unit\Fixture\RecordingRecordWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RecordDeletionServiceTest extends TestCase
{
    #[Test]
    public function hardDeletionSkipsTcaAndReturnsAffectedCount(): void
    {
        $writer = new RecordingRecordWriter(4);
        $fields = new FixedDeletionFieldProvider();
        $service = new RecordDeletionService($writer, $fields);

        $result = $service->execute(new DeletionRequest(
            'tx_without_tca',
            '1 = 1',
            connectionName: 'null',
            mode: DeleteMode::Hard,
        ));

        $this->assertSame(4, $result->getAffectedRows());
        $this->assertSame(0, $fields->getLookupCount());
        $this->assertNull($writer->getField());
        $this->assertSame('tx_without_tca', $writer->getTable());
        $this->assertSame('1 = 1', $writer->getWhere());
        $this->assertSame('null', $writer->getConnectionName());
    }

    #[Test]
    #[DataProvider('flagModeProvider')]
    public function flagModeWritesConfiguredField(DeleteMode $mode, string $field): void
    {
        $writer = new RecordingRecordWriter(3);
        $service = new RecordDeletionService($writer, new FixedDeletionFieldProvider());

        $result = $service->execute(new DeletionRequest(
            'tt_content',
            ' deleted = 1 ',
            connectionName: 'Reporting',
            mode: $mode,
        ));

        $this->assertSame(3, $result->getAffectedRows());
        $this->assertSame($field, $writer->getField());
        $this->assertSame(' deleted = 1 ', $writer->getWhere());
        $this->assertSame('Reporting', $writer->getConnectionName());
    }

    /** @return iterable<string, array{DeleteMode, string}> */
    public static function flagModeProvider(): iterable
    {
        yield 'disable' => [DeleteMode::Disable, 'is_inactive'];
        yield 'soft' => [DeleteMode::Soft, 'is_deleted'];
    }

    #[Test]
    public function defaultsToSoftDeletionAndReturnsZeroResult(): void
    {
        $writer = new RecordingRecordWriter();
        $service = new RecordDeletionService($writer, new FixedDeletionFieldProvider());

        $result = $service->execute(new DeletionRequest('tt_content', 'uid = 0'));

        $this->assertSame(0, $result->getAffectedRows());
        $this->assertSame('is_deleted', $writer->getField());
        $this->assertNull($writer->getConnectionName());
    }

    #[Test]
    public function missingFieldPreventsWrites(): void
    {
        $writer = new RecordingRecordWriter();
        $cause = new DeletionFieldUnavailableException('tt_content', 'ctrl.delete');
        $service = new RecordDeletionService($writer, new FixedDeletionFieldProvider($cause));
        try {
            $service->execute(new DeletionRequest('tt_content', '1 = 1'));
            $this->fail('Missing TCA must fail.');
        } catch (DeletionFieldUnavailableException $exception) {
            $this->assertSame($cause, $exception);
            $this->assertSame(0, $writer->getWriteCount());
        }
    }

    #[Test]
    public function writeFailurePropagatesWithoutResult(): void
    {
        $cause = new RecordWriteFailedException('tt_content', 'delete', new \RuntimeException());
        $service = new RecordDeletionService(
            new RecordingRecordWriter(error: $cause),
            new FixedDeletionFieldProvider(),
        );
        $this->expectExceptionObject($cause);

        $service->execute(new DeletionRequest('tt_content', '1 = 1', mode: DeleteMode::Hard));
    }
}
