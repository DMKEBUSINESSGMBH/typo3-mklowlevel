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

use DMK\Mklowlevel\Command\DeleteFromDatabaseCommand;
use DMK\Mklowlevel\Configuration\ConfiguredDeleteSetProvider;
use DMK\Mklowlevel\Console\DeletionCommandInput;
use DMK\Mklowlevel\Console\ExceptionChainRenderer;
use DMK\Mklowlevel\Database\Service\RecordDeletionService;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

trait CreatesDeletionCommand
{
    private function createCommand(
        RecordingRecordWriter $writer,
        LoggerInterface $logger = new NullLogger(),
    ): DeleteFromDatabaseCommand {
        return new DeleteFromDatabaseCommand(
            new RecordDeletionService($writer, new FixedDeletionFieldProvider()),
            new DeletionCommandInput(new ConfiguredDeleteSetProvider()),
            $logger,
            new ExceptionChainRenderer(),
        );
    }
}
