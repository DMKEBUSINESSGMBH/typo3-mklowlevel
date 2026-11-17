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

namespace DMK\Mklowlevel\Command;

use DMK\Mklowlevel\Console\ExceptionChainRenderer;
use DMK\Mklowlevel\Database\Dto\DeletionRequest;
use DMK\Mklowlevel\Database\Enum\DeleteMode;
use DMK\Mklowlevel\Database\Exception\DeletionFieldUnavailableException;
use DMK\Mklowlevel\Database\Exception\RecordWriteFailedException;
use DMK\Mklowlevel\Database\Service\RecordDeletionService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidArgumentException;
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

        Without --connection, TYPO3 selects the connection mapped to the table (or Default).
        Its default is PHP null; --connection=null selects a connection literally named null.
        The default mode is soft. Both options require a value when supplied.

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
        private readonly LoggerInterface $logger,
        private readonly ExceptionChainRenderer $errorRenderer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('table', InputArgument::REQUIRED, 'Database table to modify.')
            ->addArgument('where', InputArgument::REQUIRED, 'Raw SQL predicate in the selected database dialect.')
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
        $request = $this->createDeletionRequest($input);
        try {
            $result = $this->deletionService->execute($request);
        } catch (DeletionFieldUnavailableException|RecordWriteFailedException $exception) {
            $reason = $this->errorRenderer->getText($exception);
            $this->logger->error('Record deletion failed: {reason}', ['reason' => $reason, 'exception' => $exception]);
            $output->writeln('<error>'.OutputFormatter::escape($reason).'</error>');

            return Command::FAILURE;
        }

        $output->writeln(sprintf('Affected rows: %d', $result->getAffectedRows()));

        return Command::SUCCESS;
    }

    private function createDeletionRequest(InputInterface $input): DeletionRequest
    {
        $table = (string) $input->getArgument('table');
        $where = (string) $input->getArgument('where');
        if ('' === trim($table) || '' === trim($where)) {
            throw new InvalidArgumentException('Arguments table and where must not be blank.');
        }

        return new DeletionRequest(
            $table,
            $where,
            connectionName: $this->getConnectionName($input),
            mode: $this->getMode($input),
        );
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
