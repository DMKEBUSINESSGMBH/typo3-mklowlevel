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

namespace DMK\Mklowlevel\Tests\Unit\Persistence;

use DMK\Mklowlevel\Persistence\StoredFailureDecoder;
use DMK\Mklowlevel\Tests\Unit\Fixture\UnserializationTrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StoredFailureDecoderTest extends TestCase
{
    #[Test]
    #[DataProvider('failureProvider')]
    public function returnsReadableMessageOrOriginalValue(string $stored, string $expected): void
    {
        $this->assertSame($expected, (new StoredFailureDecoder())->getMessage($stored));
    }

    /** @return iterable<string, array{string, string}> */
    public static function failureProvider(): iterable
    {
        yield 'json' => ['{"message":"failed"}', 'failed'];
        yield 'serialized' => ['a:1:{s:7:"message";s:6:"failed";}', 'failed'];
        yield 'multiline json' => ['{"message":"  first\nsecond  "}', "  first\nsecond  "];
        yield 'multiline serialized' => [serialize(['message' => "first\nsecond"]), "first\nsecond"];
        yield 'raw text' => ['plain error', 'plain error'];
        yield 'broken json' => ['{"message":', '{"message":'];
        yield 'broken serialized' => ['a:1:{', 'a:1:{'];
        yield 'missing message' => ['{"code":7}', '{"code":7}'];
        yield 'blank message' => ['{"message":"  "}', '{"message":"  "}'];
        yield 'numeric message' => ['{"message":7}', '{"message":7}'];
        yield 'array message' => ['{"message":[]}', '{"message":[]}'];
        yield 'serialized boolean' => ['b:0;', 'b:0;'];
        yield 'empty input' => ['', ''];
        yield 'object' => ['O:8:"stdClass":0:{}', 'O:8:"stdClass":0:{}'];
    }

    #[Test]
    public function neverInstantiatesSerializedObjects(): void
    {
        $stored = serialize(new UnserializationTrap());

        $this->assertSame($stored, (new StoredFailureDecoder())->getMessage($stored));
    }

    #[Test]
    #[DataProvider('serializedProvider')]
    public function restoresPreviousErrorHandler(string $stored): void
    {
        $previousHandler = fn (): bool => false;
        set_error_handler($previousHandler);
        try {
            (new StoredFailureDecoder())->getMessage($stored);
            $restoredHandler = set_error_handler($previousHandler);
            restore_error_handler();
            $this->assertSame($previousHandler, $restoredHandler);
        } finally {
            restore_error_handler();
        }
    }

    /** @return iterable<string, array{string}> */
    public static function serializedProvider(): iterable
    {
        yield 'valid' => ['a:1:{s:7:"message";s:6:"failed";}'];
        yield 'invalid' => ['a:1:{'];
    }
}
