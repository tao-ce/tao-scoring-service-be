<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Score;

use App\Domain\Entity\DeliveryExecution;
use App\Factory\ScorableItemFactory;
use App\Factory\ScorableTestFactory;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Exception\UnprocessableTestException;
use App\Scoring\Registry\ScoringEngineRegistry;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Throwable;

class DeliveryExecutionItemScorer
{
    public function __construct(
        private readonly ScoringEngineRegistry $scoringEngineRegistry,
        private readonly ScorableItemFactory $scorableItemFactory,
        private readonly ScorableTestFactory $scorableTestFactory,
        private readonly LoggerInterface $logger,
    ) { }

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
     * @throws UnrecoverableMessageHandlingException
     */
    public function scoreTest(
        string $tenantId,
        DeliveryExecution $deliveryExecution,
        AssessmentTestInterface $assessmentTest
    ): void {
        try {
            $scorableTest = $this->scorableTestFactory->createFromTest($assessmentTest);
            $this->validateTestEngine($tenantId, $assessmentTest);
            $deliveryExecution->setScorableTest($scorableTest);
        } catch (UnprocessableTestException $unprocessableTestException) {
            $this->logScoringEngineNotFoundForTest($tenantId, $deliveryExecution, $assessmentTest);
        } catch (Throwable $throwable) {
            $errorMessage = $this->getErrorProcessingTestMessage($tenantId, $deliveryExecution, $assessmentTest, $throwable);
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

    /**
     * @throws UnprocessableTestException
     */
    private function validateTestEngine(
        string $tenantId,
        AssessmentTestInterface $assessmentTest
    ): void
    {
        $scoringEngines = $this->scoringEngineRegistry->getScoringEnginesForTest($assessmentTest);

        foreach ($scoringEngines->getAll() as $scoringEngine) {
            $this->logger->info(
                sprintf(
                    '[T:%s] Test `%s` will be scored by `%s`',
                    $tenantId,
                    $assessmentTest->getIdentifier(),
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

    private function logScoringEngineNotFoundForTest(
        string $tenantId,
        DeliveryExecution $deliveryExecution,
        AssessmentTestInterface $test
    ): void {
        $this->logger->warning(
            sprintf(
                '[T:%s] No scoring engine has been found for an externally scorable Test `%s` of delivery `%s`',
                $tenantId,
                $test->getIdentifier(),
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

    private function getErrorProcessingTestMessage(
        string $tenantId,
        DeliveryExecution $deliveryExecution,
        AssessmentTestInterface $test,
        Throwable $throwable
    ): string {
        return sprintf(
            '[T:%s] Error during processing Test `%s` of delivery `%s`: %s',
            $tenantId,
            $test->getIdentifier(),
            $deliveryExecution->getDelivery()->getTaoIdentifier(),
            $throwable->getMessage()
        );
    }
}