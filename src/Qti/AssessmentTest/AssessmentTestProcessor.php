<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest;

use App\Domain\Entity\Delivery;
use App\Qti\AssessmentTest\Collection\AssessmentTestCollection;
use App\Qti\AssessmentTest\Exception\AssessmentTestProcessorException;
use App\Scoring\Engine\ScoringEngineInterface;
use App\Scoring\Exception\ScoringEngineRecoverableException;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Flusher\ScoringEnginesFlusher;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Service\Delivery\DeliveryUpdater;
use Psr\Log\LoggerInterface;
use Throwable;

class AssessmentTestProcessor
{
    public function __construct(
        private ScoringengineRegistry $scoringEngineRegistry,
        private ScoringEnginesFlusher $scoringEnginesFlusher,
        private DeliveryUpdater $deliveryUpdater,
        private LoggerInterface $logger
    ) { }

    /**
     * @throws AssessmentTestProcessorException
     */
    public function process(AssessmentTestCollection $tests, Delivery $delivery): void
    {
        foreach ($tests->getTests() as $test) {

            if ($test->hasOutcomeDeclarations() && $test->isHumanScored()) {
                $this->deliveryUpdater->updateDeliverySetTestLevelScorable($delivery);
                $this->prepareTestForSendingToScoringEngine($test, $delivery);

                continue;
            }

            $qtiItems = $this->getItems($test, $delivery);

            if (!empty($qtiItems)) {

                if ($test->hasHumanScoredItem() || $test->hasExternallyScoredItem()) {
                    $this->deliveryUpdater->updateDeliverySetItemLevelScorable($delivery);
                }

                foreach ($qtiItems as $item) {
                    $this->prepareItemForSendingToScoringEngine($item, $delivery);
                }
            }
        }

        try {
            $this->scoringEnginesFlusher->flushDeliveries();
        } catch (ScoringEngineRecoverableException $exception) {
            // Throw exception as it is, allowing messenger to retry an action
            throw $exception;
        } catch (Throwable $exception) {
            $errorMessage = sprintf(
                '[T:%s] Unable to flush scoring engines: %s',
                $delivery->getTenantId(),
                $exception->getMessage()
            );
            $this->logger->error($errorMessage);

            // TODO: Probably we have to remove delivery both physically and from DB, otherwise it becomes useless here

            throw AssessmentTestProcessorException::fromProcess($delivery, $exception);
        }
    }

    /**
     * @return AssessmentItemInterface[]
     * @throws AssessmentTestProcessorException
     */
    private function getItems(AssessmentTestInterface $assessmentTest, Delivery $delivery): array
    {
        try {
            $assessmentItems = $assessmentTest->getItems();

            $this->logger->debug(
                sprintf(
                    '[T:%s] %d scorable items were extracted from the delivery `%s`',
                    $delivery->getTenantId(),
                    count($assessmentItems),
                    $delivery->getTaoIdentifier()
                )
            );

            return $assessmentItems;
        } catch (Throwable $exception) {
            $errorMessage = sprintf(
                '[T:%s] Unable to extract items from the delivery `%s`: %s',
                $delivery->getTenantId(),
                $delivery->getTaoIdentifier(),
                $exception->getMessage()
            );

            $this->logger->error($errorMessage);

            // TODO: Probably we have to remove delivery both physically and from DB, otherwise it becomes useless here

            throw AssessmentTestProcessorException::fromGetItems($delivery, $exception);
        }
    }

    /**
     * @throws AssessmentTestProcessorException
     */
    private function prepareItemForSendingToScoringEngine(AssessmentItemInterface $item, Delivery $delivery): void
    {
        try {
            $this->deliverItem($delivery, $item);
        } catch (UnprocessableItemException $exception) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Item `%s` of delivery `%s` wont be delivered due to lack of matching scoring engine',
                    $delivery->getTenantId(),
                    $item->getIdentifier(),
                    $delivery->getTaoIdentifier()
                )
            );
        } catch (Throwable $exception) {
            $errorMessage = sprintf(
                '[T:%s] Error during processing item `%s` of delivery `%s`: %s',
                $delivery->getTenantId(),
                $item->getIdentifier(),
                $delivery->getTaoIdentifier(),
                $exception->getMessage()
            );

            $this->logger->error($errorMessage);

            throw AssessmentTestProcessorException::fromPrepareItemForSendingToScoringEngine(
                $item,
                $delivery,
                $exception
            );
        }
    }


    /**
     * @throws AssessmentTestProcessorException
     */
    private function prepareTestForSendingToScoringEngine(AssessmentTestInterface $test, Delivery $delivery): void
    {
        try {
            $this->deliverTest($delivery, $test);
        } catch (UnprocessableItemException $exception) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Test `%s` of delivery `%s` wont be delivered due to lack of matching scoring engine',
                    $delivery->getTenantId(),
                    $test->getIdentifier(),
                    $delivery->getTaoIdentifier()
                )
            );
        } catch (Throwable $exception) {
            $errorMessage = sprintf(
                '[T:%s] Error during processing test `%s` of delivery `%s`: %s',
                $delivery->getTenantId(),
                $test->getIdentifier(),
                $delivery->getTaoIdentifier(),
                $exception->getMessage()
            );

            $this->logger->error($errorMessage);

            throw AssessmentTestProcessorException::fromPrepareTestForSendingToScoringEngine(
                $test,
                $delivery,
                $exception
            );
        }
    }
    
    /**
     * @throws UnprocessableItemException
     */
    private function deliverItem(Delivery $delivery, AssessmentItemInterface $item): void
    {
        $scoringEngines = $this->scoringEngineRegistry->getScoringEnginesForItem($item);
    
        foreach ($scoringEngines->getAll() as $scoringEngine) {
            $this->deliverItemToEngine($scoringEngine, $delivery, $item);
        }
    }

    private function deliverTest(Delivery $delivery, AssessmentTestInterface $test): void
    {
        $scoringEngines = $this->scoringEngineRegistry->getScoringEnginesForTest($test);

        foreach ($scoringEngines->getAll() as $scoringEngine) {
            $this->deliverTestToEngine($scoringEngine, $delivery, $test);
        }
    }
    
    private function deliverItemToEngine(
        ScoringEngineInterface $scoringEngine,
        Delivery $delivery,
        AssessmentItemInterface $item
    ): void {
        $this->logger->info(
            sprintf(
                '[T:%s] Item `%s` of delivery `%s` will be delivered by `%s`',
                $delivery->getTenantId(),
                $item->getIdentifier(),
                $delivery->getTaoIdentifier(),
                get_class($scoringEngine)
            )
        );
        
        $scoringEngine->deliver($delivery, $item);
    }

    private function deliverTestToEngine(
        ScoringEngineInterface $scoringEngine,
        Delivery $delivery,
        AssessmentTestInterface $test
    ): void {
        $this->logger->info(
            sprintf(
                '[T:%s] Test `%s` of delivery `%s` will be delivered by `%s`',
                $delivery->getTenantId(),
                $test->getIdentifier(),
                $delivery->getTaoIdentifier(),
                get_class($scoringEngine)
            )
        );

        $scoringEngine->deliverTest($delivery, $test);
    }
}
