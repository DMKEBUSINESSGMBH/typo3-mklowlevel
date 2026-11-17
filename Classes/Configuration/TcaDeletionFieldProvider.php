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

namespace DMK\Mklowlevel\Configuration;

use DMK\Mklowlevel\Database\Exception\DeletionFieldUnavailableException;
use DMK\Mklowlevel\Database\Service\DeletionFieldProviderInterface;
use TYPO3\CMS\Core\Schema\Capability\TcaSchemaCapability;
use TYPO3\CMS\Core\Schema\Exception\UndefinedFieldException;
use TYPO3\CMS\Core\Schema\TcaSchema;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

final readonly class TcaDeletionFieldProvider implements DeletionFieldProviderInterface
{
    private const DISABLED_CONFIGURATION = 'ctrl.enablecolumns.disabled';

    private const DELETE_CONFIGURATION = 'ctrl.delete';

    public function __construct(private TcaSchemaFactory $schemaFactory)
    {
    }

    public function getDisabledField(string $table): string
    {
        $capability = TcaSchemaCapability::RestrictionDisabledField;
        $schema = $this->getSchemaWithCapability($table, $capability, self::DISABLED_CONFIGURATION);
        try {
            $field = $schema->getCapability(TcaSchemaCapability::RestrictionDisabledField)->getFieldName();
        } catch (UndefinedFieldException $exception) {
            throw new DeletionFieldUnavailableException($table, self::DISABLED_CONFIGURATION, $exception);
        }

        $this->assertNonBlankField($table, $field, self::DISABLED_CONFIGURATION);

        return $field;
    }

    public function getDeleteField(string $table): string
    {
        $schema = $this->getSchemaWithCapability($table, TcaSchemaCapability::SoftDelete, self::DELETE_CONFIGURATION);
        $field = $schema->getCapability(TcaSchemaCapability::SoftDelete)->getFieldName();
        $this->assertNonBlankField($table, $field, self::DELETE_CONFIGURATION);

        return $field;
    }

    /** @throws DeletionFieldUnavailableException */
    private function getSchemaWithCapability(
        string $table,
        TcaSchemaCapability $capability,
        string $configuration,
    ): TcaSchema {
        if (!$this->schemaFactory->has($table)) {
            throw new DeletionFieldUnavailableException($table, $configuration);
        }

        $schema = $this->schemaFactory->get($table);
        if (!$schema->hasCapability($capability)) {
            throw new DeletionFieldUnavailableException($table, $configuration);
        }

        return $schema;
    }

    /** @throws DeletionFieldUnavailableException */
    private function assertNonBlankField(string $table, string $field, string $configuration): void
    {
        if ('' === trim($field)) {
            throw new DeletionFieldUnavailableException($table, $configuration);
        }
    }
}
