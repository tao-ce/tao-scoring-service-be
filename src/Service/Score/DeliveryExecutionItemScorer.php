<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Score;

use App\Domain\Entity\DeliveryExecution;
use App\Factory\ScorableItemFactory;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Registry\ScoringEngineRegistry;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Throwable;

class DeliveryExecutionItemScorer
{
    private ScoringEngineRegistry $scoringEngineRegistry;
    private ScorableItemFactory $scorableItemFactory;
    private LoggerInterface $logger;

    public function __construct(
        ScoringEngineRegistry $scoringEngineRegistry,
        ScorableItemFactory $scorableItemFactory,
        LoggerInterface $logger
    ) {
        $this->scoringEngineRegistry = $scoringEngineRegistry;
        $this->scorableItemFactory = $scorableItemFactory;
        $this->logger = $logger;
    }

    /**
     * @throws UnrecoverableMessageHandlingException
     */
    public function score(
        string $tenantId,
        DeliveryExecution $deliveryExecution,
        AssessmentItemInterface $item
    ): void {
        try {
            $scorableItem = $this->scorableItemFactory->createFromItem($item);
            $this->validateItemEngine($tenantId, $item);
            $deliveryExecution->addScorableItem($scorableItem);
        } catch (UnprocessableItemException $unprocessableItemException) {
            $this->logScoringEngineNotFound($tenantId, $deliveryExecution, $item);
        } catch (Throwable $throwable) {
            $errorMessage = $this->getErrorProcessingItemMessage($tenantId, $deliveryExecution, $item, $throwable);
            $this->logger->error($errorMessage);

            throw new UnrecoverableMessageHandlingException($errorMessage, $throwable->getCode(), $throwable);
        }
    }

    /**
     * @throws UnprocessableItemException
     */
    private function validateItemEngine(string $tenantId, AssessmentItemInterface $item): void
    {
        $scoringEngines = $this->scoringEngineRegistry->getScoringEnginesForItem($item);

        foreach ($scoringEngines->getAll() as $scoringEngine) {
            $this->logger->info(
                sprintf(
                    '[T:%s] Item `%s` will be scored by `%s`',
                    $tenantId,
                    $item->getIdentifier(),
                    get_class($scoringEngine)
                )
            );
        }
    }

    private function logScoringEngineNotFound(
        string $tenantId,
        DeliveryExecution $deliveryExecution,
        AssessmentItemInterface $item
    ): void {
        $this->logger->warning(
            sprintf(
                '[T:%s] No scoring engine has been found for an externally scorable item `%s` of delivery `%s`',
                $tenantId,
                $item->getIdentifier(),
                $deliveryExecution->getDelivery()->getTaoIdentifier()
            )
        );
    }

    private function getErrorProcessingItemMessage(
        string $tenantId,
        DeliveryExecution $deliveryExecution,
        AssessmentItemInterface $item,
        Throwable $throwable
    ): string {
        return sprintf(
            '[T:%s] Error during processing item `%s` of delivery `%s`: %s',
            $tenantId,
            $item->getIdentifier(),
            $deliveryExecution->getDelivery()->getTaoIdentifier(),
            $throwable->getMessage()
        );
    }
}
