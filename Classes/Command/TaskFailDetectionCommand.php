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

use DMK\Mklowlevel\Service\TaskFailDetectionService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'mklowlevel:taskFailDetection',
    description: 'Report failed Scheduler tasks by email.',
    help: <<<'HELP'
        mklowlevel:taskFailDetection developer@example.org [--remember-after=3600]

        receiver must be one valid email address. --remember-after is a nonnegative integer in seconds.
        Expired faildetected markers are reset using a strict timestamp comparison.
        Enabled tasks with a stored execution failure and faildetected = 0 are reported in one text email.
        The email includes task UIDs, identifiers and errors from lastexecution_failure.
        Notification markers are updated after the mail transport accepts the message.
        The system mail transport and sender settings apply. No task is excluded by command or UID.
        Detected failures do not cause a nonzero exit; database and mail errors do.
        HELP,
)]
final class TaskFailDetectionCommand extends Command
{
    public function __construct(private readonly TaskFailDetectionService $detectionService)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('receiver', InputArgument::REQUIRED, 'Recipient email address.')
            ->addOption(
                'remember-after',
                null,
                InputOption::VALUE_REQUIRED,
                'Reminder interval in seconds (nonnegative integer).',
                '3600',
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $receiver = (string) $input->getArgument('receiver');
        if (false === filter_var($receiver, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Argument receiver must be one valid email address.');
        }

        $interval = (string) $input->getOption('remember-after');
        $rememberAfter = filter_var($interval, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if (false === $rememberAfter) {
            throw new \InvalidArgumentException('Option --remember-after must be a nonnegative integer in seconds.');
        }

        $count = $this->detectionService->execute($receiver, $rememberAfter);
        $output->writeln(sprintf('Detected failed tasks: %d', $count));

        return Command::SUCCESS;
    }
}
