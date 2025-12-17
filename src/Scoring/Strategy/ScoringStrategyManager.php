<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Strategy;

use App\Domain\Entity\DeliveryExecution;
use App\Scoring\Exception\ScoringStrategyManagerException;
use App\Scoring\Exception\ScoringStrategyRunException;
use App\Scoring\Exception\UnscorableDeliveryExecutionException;
use App\Scoring\Registry\ScoringStrategyRegistry;
use Psr\Log\LoggerInterface;
use Throwable;
class ScoringStrategyManager
{
    public function __construct(
        private readonly ScoringStrategyRegistry $scoringStrategyRegistry,
        private readonly LoggerInterface $logger,
    ) { }

    /**
     * @throws ScoringStrategyManagerException
     * @throws ScoringStrategyRunException
     */
    public function execute(DeliveryExecution $deliveryExecution): void
    {
        $scoringStrategy = $this->getScoringStrategy($deliveryExecution);

        try {
            $scoringStrategy->run($deliveryExecution);
        }
        catch (ScoringStrategyRunException $exception) {

            $this->logger->debug(
                sprintf(
                    '[T:%s] ScoringStrategy: `%s` for DeliveryExecution `%s` was terminated',
                    $deliveryExecution->getTenantId(),
                    $scoringStrategy->getName(),
                    $deliveryExecution->getTaoIdentifier()
                )
            );

            throw $exception;
        }
        catch (Throwable $exception) {

            $this->logger->error(
                sprintf(
                    '[T:%s] ScoringStrategy: `%s` failed for DeliveryExecution `%s`: %s',
                    $deliveryExecution->getTenantId(),
                    $scoringStrategy->getName(),
                    $deliveryExecution->getTaoIdentifier(),
                    $exception->getMessage()
                )
            );

            throw new ScoringStrategyManagerException($exception->getMessage());
        }
    }


    /**
     * @throws ScoringStrategyManagerException
     */
    private function getScoringStrategy(DeliveryExecution $deliveryExecution): ScoringStrategyInterface
    {
        try {
            $scoringStrategy = $this->scoringStrategyRegistry->getScoringStrategyForDeliveryExecution($deliveryExecution);
        } catch (UnscorableDeliveryExecutionException $exception) {

            $this->logger->debug(
                sprintf('[T:%s] ScoringStrategy for DeliveryExecution `%s` not found',
                    $deliveryExecution->getTenantId(),
                    $deliveryExecution->getTaoIdentifier()
                )
            );

            throw new ScoringStrategyManagerException($exception->getMessage());
        }

        $this->logger->debug(
            sprintf('[T:%s] ScoringStrategy selected for DeliveryExecution `%s`: %s',
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getTaoIdentifier(),
            $scoringStrategy->getName()
            )
        );

        return $scoringStrategy;
    }
}