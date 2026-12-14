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

namespace DMK\Mklowlevel\Command;

use DMK\Mklowlevel\Console\DeletionCommandInput;
use DMK\Mklowlevel\Console\ExceptionChainRenderer;
use DMK\Mklowlevel\Database\Dto\DeletionRequest;
use DMK\Mklowlevel\Database\Exception\DeleteSetUnavailableException;
use DMK\Mklowlevel\Database\Exception\DeletionFieldUnavailableException;
use DMK\Mklowlevel\Database\Exception\RecordWriteFailedException;
use DMK\Mklowlevel\Database\Service\RecordDeletionService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'mklowlevel:deleteFromDatabase',
    description: 'Disable or delete records matching a SQL condition.',
    help: <<<'HELP'
        mklowlevel:deleteFromDatabase tt_content "pid = 42" [--connection=NAME] [--mode=soft]
        mklowlevel:deleteFromDatabase --delete-set=expired-signups [--connection=NAME] [--mode=soft]

        On the CLI, supply either a table and SQL predicate or a configured delete set.
        Scheduler tasks require --delete-set. Clear both positional fields in existing tasks.

        Without --connection, TYPO3 selects the connection mapped to the table (or Default).
        Its default is PHP null; --connection=null selects a connection literally named null.
        The default mode is soft. All options require a value when supplied.

        disable sets TCA ctrl.enablecolumns.disabled to 1; soft sets ctrl.delete to 1.
        Both modes require usable TCA configuration. hard directly deletes records without TCA.
        The SQL predicate is used verbatim without additional record filters. Quote it for your shell
        and use the selected connection's SQL dialect. "1 = 1" explicitly matches every record.
        No DataHandler processing, relation cleanup or cache clearing is performed.
        HELP,
)]
final class DeleteFromDatabaseCommand extends Command
{
    public function __construct(
        private readonly RecordDeletionService $deletionService,
        private readonly DeletionCommandInput $commandInput,
        private readonly LoggerInterface $logger,
        private readonly ExceptionChainRenderer $errorRenderer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $cliHint = 'CLI only. Use --delete-set in the Scheduler.';
        $this->addArgument('table', InputArgument::OPTIONAL, 'Database table. '.$cliHint)
            ->addArgument('where', InputArgument::OPTIONAL, 'SQL predicate. '.$cliHint)
            ->addOption('delete-set', null, InputOption::VALUE_REQUIRED, 'Name of the configured table and SQL pair.')
            ->addOption('connection', null, InputOption::VALUE_REQUIRED, 'Override the table-mapped connection.')
            ->addOption(
                'mode',
                null,
                InputOption::VALUE_REQUIRED,
                'Deletion mode: disable, soft or hard.',
                DeletionRequest::DEFAULT_MODE->value,
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $request = $this->commandInput->getDeletionRequest($input);
            $result = $this->deletionService->execute($request);
        } catch (DeleteSetUnavailableException|DeletionFieldUnavailableException|RecordWriteFailedException $error) {
            $reason = $this->errorRenderer->getText($error);
            $this->logger->error('Record deletion failed: {reason}', ['reason' => $reason, 'exception' => $error]);
            $output->writeln('<error>'.OutputFormatter::escape($reason).'</error>');

            return Command::FAILURE;
        }

        $output->writeln(sprintf('Affected rows: %d', $result->getAffectedRows()));

        return Command::SUCCESS;
    }
}
