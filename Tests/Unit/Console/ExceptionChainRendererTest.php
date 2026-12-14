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

namespace DMK\Mklowlevel\Tests\Unit\Console;

use DMK\Mklowlevel\Console\ExceptionChainRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ExceptionChainRendererTest extends TestCase
{
    #[Test]
    #[DataProvider('exceptionProvider')]
    public function rendersMessageAndEveryCause(\Throwable $exception, string $text): void
    {
        $this->assertSame($text, (new ExceptionChainRenderer())->getText($exception));
    }

    /** @return iterable<string, array{\Throwable, string}> */
    public static function exceptionProvider(): iterable
    {
        yield 'without cause' => [new \RuntimeException('Delivery failed.'), 'Delivery failed.'];
        yield 'one cause' => [
            new \RuntimeException('Delivery failed.', 0, new \LogicException('Connection refused')),
            'Delivery failed. Cause: LogicException: Connection refused',
        ];
        yield 'nested causes' => [
            new \RuntimeException('Store failed.', 0, new \LogicException(
                'Query failed',
                0,
                new \ErrorException('Gone'),
            )),
            'Store failed. Cause: LogicException: Query failed Cause: ErrorException: Gone',
        ];
    }
}
