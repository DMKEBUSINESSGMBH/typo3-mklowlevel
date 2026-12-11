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
