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

namespace DMK\Mklowlevel\Tests\Unit\Configuration;

use DMK\Mklowlevel\Configuration\TcaDeletionFieldProvider;
use DMK\Mklowlevel\Database\Exception\DeletionFieldUnavailableException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Schema\Exception\UndefinedFieldException;
use TYPO3\CMS\Core\Schema\Field\CheckboxFieldType;
use TYPO3\CMS\Core\Schema\Field\FieldCollection;
use TYPO3\CMS\Core\Schema\TcaSchema;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

final class TcaDeletionFieldProviderTest extends TestCase
{
    #[Test]
    public function returnsConfiguredFlagNames(): void
    {
        $provider = $this->createProvider([
            'enablecolumns' => ['disabled' => 'is_inactive'], 'delete' => 'is_deleted',
        ]);

        $this->assertSame('is_inactive', $provider->getDisabledField('tx_example'));
        $this->assertSame('is_deleted', $provider->getDeleteField('tx_example'));
    }

    #[Test]
    public function missingTableReportsConfiguration(): void
    {
        $factory = $this->createMock(TcaSchemaFactory::class);
        $factory->method('has')->with('tx_missing')->willReturn(false);
        $factory->expects($this->never())->method('get');
        $provider = new TcaDeletionFieldProvider($factory);
        $this->expectException(DeletionFieldUnavailableException::class);
        $this->expectExceptionMessage('ctrl.delete');

        $provider->getDeleteField('tx_missing');
    }

    /** @param array<string, mixed> $configuration */
    #[Test]
    #[DataProvider('invalidDisabledFieldProvider')]
    public function rejectsUnusableDisabledField(array $configuration): void
    {
        $provider = $this->createProvider($configuration);
        $this->expectException(DeletionFieldUnavailableException::class);
        $this->expectExceptionMessage('ctrl.enablecolumns.disabled');

        $provider->getDisabledField('tx_example');
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function invalidDisabledFieldProvider(): iterable
    {
        yield 'missing' => [[]];
        yield 'empty' => [['enablecolumns' => ['disabled' => '']]];
        yield 'blank' => [['enablecolumns' => ['disabled' => '  ']]];
        yield 'unknown column' => [['enablecolumns' => ['disabled' => 'missing']]];
    }

    /** @param array<string, mixed> $configuration */
    #[Test]
    #[DataProvider('invalidDeleteFieldProvider')]
    public function rejectsUnusableDeleteField(array $configuration): void
    {
        $provider = $this->createProvider($configuration);
        $this->expectException(DeletionFieldUnavailableException::class);
        $this->expectExceptionMessage('ctrl.delete');

        $provider->getDeleteField('tx_example');
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function invalidDeleteFieldProvider(): iterable
    {
        yield 'missing' => [[]];
        yield 'empty' => [['delete' => '']];
        yield 'blank' => [['delete' => '  ']];
    }

    #[Test]
    public function missingColumnPreservesTheCause(): void
    {
        $provider = $this->createProvider(['enablecolumns' => ['disabled' => 'missing']]);
        try {
            $provider->getDisabledField('tx_example');
            $this->fail('Missing column must fail.');
        } catch (DeletionFieldUnavailableException $exception) {
            $this->assertInstanceOf(UndefinedFieldException::class, $exception->getPrevious());
        }
    }

    /** @param array<string, mixed> $configuration */
    private function createProvider(array $configuration): TcaDeletionFieldProvider
    {
        $factory = $this->createStub(TcaSchemaFactory::class);
        $factory->method('has')->willReturn(true);
        $factory->method('get')->willReturn(new TcaSchema('tx_example', new FieldCollection([
            'is_inactive' => new CheckboxFieldType('is_inactive', []),
        ]), $configuration));

        return new TcaDeletionFieldProvider($factory);
    }
}
