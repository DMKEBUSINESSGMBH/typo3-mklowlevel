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

namespace DMK\Mklowlevel\Console;

use DMK\Mklowlevel\Database\Dto\DeleteSet;
use DMK\Mklowlevel\Database\Dto\DeletionRequest;
use DMK\Mklowlevel\Database\Enum\DeleteMode;
use DMK\Mklowlevel\Database\Service\DeleteSetProviderInterface;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Input\InputInterface;

final readonly class DeletionCommandInput
{
    public function __construct(private DeleteSetProviderInterface $deleteSets)
    {
    }

    public function getDeletionRequest(InputInterface $input): DeletionRequest
    {
        $deleteSet = $this->getDeleteSet($input);

        return new DeletionRequest(
            $deleteSet->getTable(),
            $deleteSet->getWhere(),
            connectionName: $this->getConnectionName($input),
            mode: $this->getMode($input),
        );
    }

    private function getDeleteSet(InputInterface $input): DeleteSet
    {
        $table = $input->getArgument('table') ?? '';
        $where = $input->getArgument('where') ?? '';
        if (!is_string($table) || !is_string($where)) {
            throw new InvalidArgumentException('Arguments table and where must be strings.');
        }

        $setName = $input->getOption('delete-set');
        if (null !== $setName) {
            if (!is_string($setName) || '' === trim($setName)) {
                throw new InvalidArgumentException('Option --delete-set requires a nonempty set name.');
            }

            if ('' !== trim($table) || '' !== trim($where)) {
                throw new InvalidArgumentException('Leave table and where blank when using --delete-set.');
            }

            return $this->deleteSets->getDeleteSet($setName);
        }

        return $this->getRawDeleteSet($input, $table, $where);
    }

    private function getRawDeleteSet(InputInterface $input, string $table, string $where): DeleteSet
    {
        // Scheduler tasks use ArrayInput even when launched by scheduler:run on the CLI.
        if ('cli' !== PHP_SAPI || ArgvInput::class !== $input::class) {
            throw new InvalidArgumentException('Scheduler tasks require --delete-set. Leave table and where blank.');
        }

        if ('' === trim($table) || '' === trim($where)) {
            throw new InvalidArgumentException('Supply both table and where or use --delete-set.');
        }

        return new DeleteSet($table, $where);
    }

    private function getConnectionName(InputInterface $input): ?string
    {
        $connectionName = $input->getOption('connection');
        if (null !== $connectionName && (!is_string($connectionName) || '' === trim($connectionName))) {
            throw new InvalidArgumentException('Option --connection requires a nonempty connection name.');
        }

        return $connectionName;
    }

    private function getMode(InputInterface $input): DeleteMode
    {
        $mode = DeleteMode::tryFrom((string) $input->getOption('mode'));
        if (null === $mode) {
            throw new InvalidArgumentException('Option --mode must be disable, soft or hard.');
        }

        return $mode;
    }
}
