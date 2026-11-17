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

namespace DMK\Mklowlevel\Tests\Unit\Fixture;

final class DetectionTrace
{
    /** @var list<string> */
    private array $operations = [];

    public function record(string $operation): void
    {
        $this->operations[] = $operation;
    }

    /** @return list<string> */
    public function getOperations(): array
    {
        return $this->operations;
    }
}
