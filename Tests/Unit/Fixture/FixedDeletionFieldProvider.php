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

use DMK\Mklowlevel\Database\Exception\DeletionFieldUnavailableException;
use DMK\Mklowlevel\Database\Service\DeletionFieldProviderInterface;

final class FixedDeletionFieldProvider implements DeletionFieldProviderInterface
{
    private int $lookupCount = 0;

    public function __construct(private readonly ?DeletionFieldUnavailableException $error = null)
    {
    }

    public function getDisabledField(string $table): string
    {
        $this->recordLookup();

        return 'is_inactive';
    }

    public function getDeleteField(string $table): string
    {
        $this->recordLookup();

        return 'is_deleted';
    }

    public function getLookupCount(): int
    {
        return $this->lookupCount;
    }

    private function recordLookup(): void
    {
        ++$this->lookupCount;
        if ($this->error instanceof DeletionFieldUnavailableException) {
            throw $this->error;
        }
    }
}
