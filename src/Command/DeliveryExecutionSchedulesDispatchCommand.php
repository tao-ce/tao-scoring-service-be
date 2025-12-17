<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Command;

use App\Service\DeliveryExecution\DeliveryExecutionSchedulesDispatcher;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

class DeliveryExecutionSchedulesDispatchCommand extends Command
{
    public const NAME = 'ss:delivery-execution:schedules-dispatch';
    private const OPTION_LIMIT = 'limit';
    private const DELIVERY_EXECUTIONS_LIMIT = 100;

    private DeliveryExecutionSchedulesDispatcher $deliveryExecutionSchedulesDispatcher;

    public function __construct(DeliveryExecutionSchedulesDispatcher $deliveryExecutionSchedulesDispatcher)
    {
        parent::__construct(self::NAME);

        $this->deliveryExecutionSchedulesDispatcher = $deliveryExecutionSchedulesDispatcher;
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Dispatch of delivery execution scheduled')
            ->addOption(
                self::OPTION_LIMIT,
                'l',
                InputOption::VALUE_OPTIONAL,
                'Limit of delivery execution to be dispatched'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = $input->getOption(self::OPTION_LIMIT);

        try {
            $dispatched = $this->deliveryExecutionSchedulesDispatcher->dispatchSchedules(
                $limit ? (int) $limit : self::DELIVERY_EXECUTIONS_LIMIT
            );
        } catch (Throwable $throwable) {
            $output->writeln(sprintf('<error>%s</error>', $throwable->getMessage()));

            return Command::FAILURE;
        }

        $output->writeln(
            sprintf('Total schedules dispatched: %d', $dispatched)
        );

        return Command::SUCCESS;
    }
}
