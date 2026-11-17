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

use DMK\Mklowlevel\Service\TaskFreezeDetectionService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'mklowlevel:taskFreezeDetection',
    description: 'Report possibly frozen Scheduler tasks by email.',
    help: <<<'HELP'
        mklowlevel:taskFreezeDetection developer@example.org [--threshold=90] [--rememberAfter=3600]

        receiver must be one valid email address. Both options require integer values in seconds.
        --threshold must be at least 10; --rememberAfter must be nonnegative and accepts 0.
        Tasks still marked as running are evaluated against their latest start time, including parallel starts.
        Exceeded thresholds and expired reminders use strict timestamp comparisons.
        One text email lists task UIDs, identifiers, latest start timestamps, elapsed seconds and thresholds.
        The system mail transport and sender settings apply; notification markers are set after accepted mail.
        Disabled tasks are included. No task is excluded by command or UID.
        Detected freezes do not cause a nonzero exit; database and mail errors do.
        HELP,
)]
final class TaskFreezeDetectionCommand extends Command
{
    public function __construct(private readonly TaskFreezeDetectionService $detectionService)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('receiver', InputArgument::REQUIRED, 'Recipient email address.')
            ->addOption(
                'threshold',
                null,
                InputOption::VALUE_REQUIRED,
                'Maximum task runtime in seconds (integer, at least 10).',
                '90',
            )
            ->addOption(
                'rememberAfter',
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

        $threshold = filter_var(
            (string) $input->getOption('threshold'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 10]],
        );
        if (false === $threshold) {
            throw new \InvalidArgumentException('Option --threshold must be an integer of at least 10 seconds.');
        }

        $rememberAfter = filter_var(
            (string) $input->getOption('rememberAfter'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0]],
        );
        if (false === $rememberAfter) {
            throw new \InvalidArgumentException('Option --rememberAfter must be a nonnegative integer in seconds.');
        }

        $count = $this->detectionService->execute($receiver, $threshold, $rememberAfter);
        $output->writeln(sprintf('Detected frozen tasks: %d', $count));

        return Command::SUCCESS;
    }
}
