<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Command;

use App\Scoring\Submitter\HblScoringEngineSubmitter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

final class HblSubmitCommand extends Command
{
    public const NAME = 'ss:hbl:submit';

    private HblScoringEngineSubmitter $hblScoringEngineSubmitter;

    public function __construct(HblScoringEngineSubmitter $hblScoringEngineSubmitter)
    {
        parent::__construct(self::NAME);

        $this->hblScoringEngineSubmitter = $hblScoringEngineSubmitter;
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Submit all pending delivery executions to HBL Scoring Engine')
            ->addOption(
                'delivery',
                'd',
                InputOption::VALUE_OPTIONAL | InputOption::VALUE_IS_ARRAY,
                'Delivery TAO identifier to obtain the delivery executions',
                []
            )
            ->addOption(
                'delivery-execution',
                'de',
                InputOption::VALUE_OPTIONAL | InputOption::VALUE_IS_ARRAY,
                'List of delivery executions TAO identifier',
                []
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $deliveries = $input->getOption('delivery');
        $deliveryExecutions = $input->getOption('delivery-execution');

        if ($deliveries && $deliveryExecutions) {
            $output->writeln('<error>Only one of the following options can be used for filtering</error>');

            return Command::FAILURE;
        }

        [$taoIdentifiers, $type] = $this->getParameters($deliveries, $deliveryExecutions);

        try {
            $this->hblScoringEngineSubmitter->submitResponsesFrom($taoIdentifiers, $type);
        } catch (Throwable $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    private function getParameters($deliveries, $deliveryExecutions): array
    {
        if ($deliveries) {
            return [
                is_array($deliveries) ? $deliveries : [$deliveries],
                HblScoringEngineSubmitter::TYPE_DELIVERY
            ];
        }

        if ($deliveryExecutions) {
            return [
                is_array($deliveryExecutions) ? $deliveryExecutions : [$deliveryExecutions],
                HblScoringEngineSubmitter::TYPE_DELIVERY_EXECUTION
            ];
        }

        return [[], null];
    }
}
