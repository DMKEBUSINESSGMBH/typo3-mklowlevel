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

use DMK\Mklowlevel\Configuration\ConfiguredDeleteSetProvider;
use DMK\Mklowlevel\Database\Exception\DeleteSetUnavailableException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ConfiguredDeleteSetProviderTest extends TestCase
{
    #[Test]
    public function readsTheLiteralKeyAndPreservesThePredicate(): void
    {
        $where = ' (pid = 42 OR hidden = 1) AND deleted = 1 ';
        $this->configureSets(['archive/news' => ['tx_news', $where]]);

        $deleteSet = (new ConfiguredDeleteSetProvider())->getDeleteSet('archive/news');

        $this->assertSame('tx_news', $deleteSet->getTable());
        $this->assertSame($where, $deleteSet->getWhere());
    }

    #[Test]
    #[DataProvider('invalidSetsProvider')]
    public function rejectsUnavailableSet(mixed $sets): void
    {
        $this->configureSets($sets);
        $this->expectException(DeleteSetUnavailableException::class);

        (new ConfiguredDeleteSetProvider())->getDeleteSet('cleanup');
    }

    /** @return iterable<string, array{mixed}> */
    public static function invalidSetsProvider(): iterable
    {
        yield 'missing map' => [null];
        yield 'invalid map' => ['invalid'];
        yield 'unknown name' => [['other' => ['tx_news', 'pid = 42']]];
        yield 'incomplete pair' => [['cleanup' => ['tx_news']]];
        yield 'extra element' => [['cleanup' => ['tx_news', 'pid = 42', 'hard']]];
        yield 'wrong keys' => [['cleanup' => ['table' => 'tx_news', 'where' => 'pid = 42']]];
        yield 'non-string table' => [['cleanup' => [5, 'pid = 42']]];
        yield 'blank table' => [['cleanup' => ['  ', 'pid = 42']]];
        yield 'non-string predicate' => [['cleanup' => ['tx_news', true]]];
        yield 'blank predicate' => [['cleanup' => ['tx_news', " \t"]]];
    }

    /** @SuppressWarnings("PHPMD.Superglobals") */
    private function configureSets(mixed $sets): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['mklowlevel']['deleteSets'] = $sets;
    }
}
