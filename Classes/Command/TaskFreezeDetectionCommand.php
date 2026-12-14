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

use DMK\Mklowlevel\Console\ExceptionChainRenderer;
use DMK\Mklowlevel\Scheduler\Dto\FreezeDetectionRequest;
use DMK\Mklowlevel\Scheduler\Exception\DetectionStoreFailedException;
use DMK\Mklowlevel\Scheduler\Exception\NotificationDeliveryFailedException;
use DMK\Mklowlevel\Scheduler\Service\FreezeDetectionService;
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
    public function __construct(
        private readonly FreezeDetectionService $detectionService,
        private readonly LoggerInterface $logger,
        private readonly ExceptionChainRenderer $errorRenderer,
    ) {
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
                (string) FreezeDetectionRequest::DEFAULT_THRESHOLD,
            )
            ->addOption(
                'rememberAfter',
                null,
                InputOption::VALUE_REQUIRED,
                'Reminder interval in seconds (nonnegative integer).',
                (string) FreezeDetectionRequest::DEFAULT_REMEMBER_AFTER,
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $request = $this->createFreezeDetectionRequest($input);
        try {
            $result = $this->detectionService->execute($request);
        } catch (DetectionStoreFailedException|NotificationDeliveryFailedException $exception) {
            $reason = $this->errorRenderer->getText($exception);
            $this->logger->error(
                'Scheduler freeze detection failed: {reason}',
                ['reason' => $reason, 'exception' => $exception],
            );
            $output->writeln('<error>'.OutputFormatter::escape($reason).'</error>');

            return Command::FAILURE;
        }

        $output->writeln(sprintf('Detected frozen tasks: %d', $result->getDetectedTaskCount()));

        return Command::SUCCESS;
    }

    private function createFreezeDetectionRequest(InputInterface $input): FreezeDetectionRequest
    {
        $receiver = (string) $input->getArgument('receiver');
        if (false === filter_var($receiver, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Argument receiver must be one valid email address.');
        }

        return new FreezeDetectionRequest(
            $receiver,
            threshold: $this->getThreshold($input),
            rememberAfter: $this->getReminderInterval($input),
        );
    }

    private function getThreshold(InputInterface $input): int
    {
        $threshold = filter_var(
            (string) $input->getOption('threshold'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 10]],
        );
        if (false === $threshold) {
            throw new InvalidArgumentException('Option --threshold must be an integer of at least 10 seconds.');
        }

        return $threshold;
    }

    private function getReminderInterval(InputInterface $input): int
    {
        $rememberAfter = filter_var(
            (string) $input->getOption('rememberAfter'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0]],
        );
        if (false === $rememberAfter) {
            throw new InvalidArgumentException('Option --rememberAfter must be a nonnegative integer in seconds.');
        }

        return $rememberAfter;
    }
}
