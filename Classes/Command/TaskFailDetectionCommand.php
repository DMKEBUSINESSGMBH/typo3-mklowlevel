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
use DMK\Mklowlevel\Scheduler\Dto\FailureDetectionRequest;
use DMK\Mklowlevel\Scheduler\Exception\DetectionStoreFailedException;
use DMK\Mklowlevel\Scheduler\Exception\NotificationDeliveryFailedException;
use DMK\Mklowlevel\Scheduler\Service\FailureDetectionService;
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
    public function __construct(
        private readonly FailureDetectionService $detectionService,
        private readonly LoggerInterface $logger,
        private readonly ExceptionChainRenderer $errorRenderer,
    ) {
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
                (string) FailureDetectionRequest::DEFAULT_REMEMBER_AFTER,
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $request = $this->createFailureDetectionRequest($input);
        try {
            $result = $this->detectionService->execute($request);
        } catch (DetectionStoreFailedException|NotificationDeliveryFailedException $exception) {
            $reason = $this->errorRenderer->getText($exception);
            $this->logger->error(
                'Scheduler failure detection failed: {reason}',
                ['reason' => $reason, 'exception' => $exception],
            );
            $output->writeln('<error>'.OutputFormatter::escape($reason).'</error>');

            return Command::FAILURE;
        }

        $output->writeln(sprintf('Detected failed tasks: %d', $result->getDetectedTaskCount()));

        return Command::SUCCESS;
    }

    private function createFailureDetectionRequest(InputInterface $input): FailureDetectionRequest
    {
        $receiver = (string) $input->getArgument('receiver');
        if (false === filter_var($receiver, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Argument receiver must be one valid email address.');
        }

        return new FailureDetectionRequest($receiver, rememberAfter: $this->getReminderInterval($input));
    }

    private function getReminderInterval(InputInterface $input): int
    {
        $rememberAfter = filter_var(
            (string) $input->getOption('remember-after'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0]],
        );
        if (false === $rememberAfter) {
            throw new InvalidArgumentException('Option --remember-after must be a nonnegative integer in seconds.');
        }

        return $rememberAfter;
    }
}
