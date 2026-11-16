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

namespace DMK\Mklowlevel\Service;

use DMK\Mklowlevel\Enum\DeleteMode;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Schema\Capability\TcaSchemaCapability;
use TYPO3\CMS\Core\Schema\Exception\UndefinedFieldException;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

final readonly class DeleteFromDatabaseService
{
    public function __construct(
        private ConnectionPool $connectionPool,
        private TcaSchemaFactory $schemaFactory,
    ) {
    }

    public function execute(
        string $table,
        string $where,
        ?string $connectionName = null,
        DeleteMode $mode = DeleteMode::Soft,
    ): int {
        $connection = null === $connectionName
            ? $this->connectionPool->getConnectionForTable($table)
            : $this->connectionPool->getConnectionByName($connectionName);
        $queryBuilder = $connection->createQueryBuilder();

        if (DeleteMode::Hard === $mode) {
            return $queryBuilder->delete($table)->where($where)->executeStatement();
        }

        $fieldName = $this->resolveFlagField($table, $mode);

        return $queryBuilder->update($table)
            ->set($fieldName, 1, true, Connection::PARAM_INT)
            ->where($where)
            ->executeStatement();
    }

    private function resolveFlagField(string $table, DeleteMode $mode): string
    {
        $capability = DeleteMode::Disable === $mode
            ? TcaSchemaCapability::RestrictionDisabledField
            : TcaSchemaCapability::SoftDelete;
        $configuration = DeleteMode::Disable === $mode ? 'ctrl.enablecolumns.disabled' : 'ctrl.delete';
        $message = sprintf('Table "%s" requires usable TCA %s configuration.', $table, $configuration);

        if (!$this->schemaFactory->has($table)) {
            throw new \RuntimeException($message);
        }

        $schema = $this->schemaFactory->get($table);
        if (!$schema->hasCapability($capability)) {
            throw new \RuntimeException($message);
        }

        try {
            $fieldName = DeleteMode::Disable === $mode
                ? $schema->getCapability(TcaSchemaCapability::RestrictionDisabledField)->getFieldName()
                : $schema->getCapability(TcaSchemaCapability::SoftDelete)->getFieldName();
        } catch (UndefinedFieldException $undefinedFieldException) {
            throw new \RuntimeException($message, 0, $undefinedFieldException);
        }

        if ('' === trim($fieldName)) {
            throw new \RuntimeException($message);
        }

        return $fieldName;
    }
}
