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
use DMK\Mklowlevel\Persistence\TaskRowMapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TaskRowMapperTest extends TestCase
{
    #[Test]
    #[DataProvider('identifierProvider')]
    public function mapsFailedTaskTypesAndReadableMessage(string $identifier, string $expected): void
    {
        $mapper = new TaskRowMapper(new StoredFailureDecoder());

        $task = $mapper->toFailedTask([
            'uid' => '7', 'tasktype' => $identifier, 'lastexecution_failure' => '{"message":"first\nsecond"}',
        ]);

        $this->assertSame(7, $task->getUid());
        $this->assertSame($expected, $task->getIdentifier());
        $this->assertSame("first\nsecond", $task->getMessage());
    }

    #[Test]
    #[DataProvider('identifierProvider')]
    public function mapsRunningTaskTypesAndLatestStart(string $identifier, string $expected): void
    {
        $mapper = new TaskRowMapper(new StoredFailureDecoder());

        $task = $mapper->toRunningTask(['uid' => '9', 'tasktype' => $identifier, 'lastexecution_time' => '1699999909']);

        $this->assertSame(9, $task->getUid());
        $this->assertSame($expected, $task->getIdentifier());
        $this->assertSame(1699999909, $task->getLastStart());
    }

    /** @return iterable<string, array{string, string}> */
    public static function identifierProvider(): iterable
    {
        yield 'trimmed' => [' example:import ', 'example:import'];
        yield 'empty' => ['', 'Unknown task'];
        yield 'whitespace' => [" \t ", 'Unknown task'];
    }
}
