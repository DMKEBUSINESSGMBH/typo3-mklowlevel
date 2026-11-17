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
