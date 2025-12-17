<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Score;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\DeliveryExecutionItemScoreUpdaterException;
use App\Domain\Exception\ScorableItemNotFoundException;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Repository\ScorableItemRepository;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Registry\ScoringEngineRegistry;
use Psr\Log\LoggerInterface;
use Throwable;

class DeliveryExecutionItemScoreUpdater
{
    private ScorableItemRepository $scorableItemRepository;
    private ScoringEngineRegistry $scoringEngineRegistry;
    private LoggerInterface $logger;

    public function __construct(
        ScorableItemRepository $scorableItemRepository,
        ScoringEngineRegistry $scoringEngineRegistry,
        LoggerInterface $logger
    ) {
        $this->scorableItemRepository = $scorableItemRepository;
        $this->scoringEngineRegistry = $scoringEngineRegistry;
        $this->logger = $logger;
    }

    /**
     * @throws DeliveryExecutionItemScoreUpdaterException
     */
    public function updateScore(
        string $tenantId,
        DeliveryExecution $deliveryExecution,
        AssessmentItemInterface $item
    ): void {
        try {
            $itemResponse = $item->getItemResponse();
            $scorableItem = $this->scorableItemRepository->findByQtiIdentifier(
                $item->getIdentifier(),
                $deliveryExecution
            );
            $scorableItem->setResponse($itemResponse ? $itemResponse->getResponses()->toArray() : null);

            $this->scorableItemRepository->persist($scorableItem);
            $this->scorableItemRepository->flush();
        } catch (ScorableItemNotFoundException $exception) {
            $this->logger->debug($exception->getMessage());
        } catch (Throwable $exception) {
            $this->logger->error($exception->getMessage());
        }

        try {
            $this->validateItemEngine($tenantId, $item);
        } catch (UnprocessableItemException $unprocessableItemException) {
            $this->logScoringEngineNotFound($tenantId, $deliveryExecution, $item);
        } catch (Throwable $throwable) {
            $errorMessage = $this->getErrorProcessingItemMessage($tenantId, $deliveryExecution, $item, $throwable);
            $this->logger->error($errorMessage);

            throw DeliveryExecutionItemScoreUpdaterException::fromUnableScoreItem(
                $item->getIdentifier(),
                $tenantId,
                $deliveryExecution->getDelivery()->getTaoIdentifier(),
                $throwable
            );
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
