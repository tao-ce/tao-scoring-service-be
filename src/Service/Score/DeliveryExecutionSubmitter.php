<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Score;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableElementSchedule;
use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableTest;
use App\Domain\Exception\DeliveryExecutionSubmitterException;
use App\Domain\Exception\ScoringEngineValidatorException;
use App\Gateway\AssessmentResultDownloadGatewayInterface;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;
use App\Qti\AssessmentTest\Loader\AssessmentTestLoader;
use App\Repository\ScorableItemRepository;
use App\Repository\ScorableTestRepository;
use App\Scoring\Flusher\ScoringEnginesFlusherInterface;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Service\Assessment\AssessmentItemsGetter;
use App\Service\DeliveryExecution\DeliveryExecutionStatusUpdater;
use App\Service\DeliveryExecution\DeliveryExecutionStorer;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * @property mixed $submittedTests
 */
class DeliveryExecutionSubmitter
{
    /** @var ScorableItem[] */
    private array $submittedItems = [];

    /** @var ScorableTest[] */
    private array $submittedTests = [];

    public function __construct(
        private readonly AssessmentResultDownloadGatewayInterface $assessmentResultDownloadGateway,
        private readonly AssessmentItemsGetter $assessmentItemsGetter,
        private readonly AssessmentTestLoader $assessmentTestLoader,
        private readonly ScoringEngineRegistry $scoringEngineRegistry,
        private readonly ScoringEnginesFlusherInterface $scoringEnginesFlusher,
        private readonly DeliveryExecutionScorableElementValidator $deliveryExecutionScorableElementValidator,
        private readonly ScorableElementScheduleValidator $scorableElementScheduleValidator,
        private readonly DeliveryExecutionStorer $deliveryExecutionStorer,
        private readonly DeliveryExecutionStatusUpdater $deliveryExecutionStatusUpdater,
        private readonly ScorableItemRepository $scorableItemRepository,
        private readonly ScorableTestRepository $scorableTestRepository,
        private readonly LoggerInterface $logger
    ) { }

    public function submit(DeliveryExecution $deliveryExecution): void
    {
        if ($deliveryExecution->isTestLevelScorable()) {
            $test = $this->getTestFrom($deliveryExecution);

            if ($this->validateTest($deliveryExecution, $test)) {
                $scorableTest = $deliveryExecution->getScorableTest();

                /** @var ScorableElementSchedule $scorableElementSchedule */
                foreach($scorableTest->getScorableElementSchedules() as $scorableElementSchedule) {
                    if($this->validateTestSchedule($deliveryExecution, $test, $scorableElementSchedule)) {

                        $this->scoreTest(
                            $deliveryExecution,
                            $test,
                            $scorableTest,
                            $scorableElementSchedule->getEngineName());

                        $scorableElementSchedule->setStatus(ScorableElementSchedule::STATUS_SENT);
                    }
                }
            }

        } else {
            $itemCollection = $this->getItemCollectionFrom($deliveryExecution);
            foreach ($itemCollection->getItems() as $item) {
                if ($this->validateItem($deliveryExecution, $item)) {

                    $scorableItem = $deliveryExecution->getScorableItemById($item->getIdentifier());

                    /** @var ScorableElementSchedule $scorableElementSchedule */
                    foreach($scorableItem->getScorableElementSchedules() as $scorableElementSchedule) {
                        if($this->validateItemSchedule($deliveryExecution, $item, $scorableElementSchedule)) {
                            $this->scoreItem(
                                $deliveryExecution,
                                $item,
                                $scorableItem,
                                $scorableElementSchedule->getEngineName());

                            $scorableElementSchedule->setStatus(ScorableElementSchedule::STATUS_SENT);
                        }
                    }
                }
            }
        }

        $this->sendResponses($deliveryExecution);
        $this->resetScorableItem();
        $this->resetScorableTest();
        $this->updateDeliveryExecution($deliveryExecution);
    }

    private function getItemCollectionFrom(DeliveryExecution $deliveryExecution): AssessmentItemCollection
    {
        $delivery = $deliveryExecution->getDelivery();
        $assessmentResultPath = $this->assessmentResultDownloadGateway->getStoragePath(
            $delivery->getTaoIdentifier(),
            $deliveryExecution->getTaoIdentifier()
        );

        $locale = $delivery->getDefaultLocale() === $deliveryExecution->getLocale() ? null : $deliveryExecution->getLocale();

        return $this->assessmentItemsGetter->getScorableItems(
            $delivery->getTaoIdentifier(),
            $deliveryExecution->getTenantId(),
            $assessmentResultPath,
            $locale
        );
    }

    private function getTestFrom(DeliveryExecution $deliveryExecution): AssessmentTestInterface
    {
        $delivery = $deliveryExecution->getDelivery();
        $locale = $delivery->getDefaultLocale() === $deliveryExecution->getLocale() ? null : $deliveryExecution->getLocale();

        return $this->assessmentTestLoader->loadByDeliveryIdAndLocale($delivery->getTaoIdentifier(), $locale);
    }

    private function validateItem(DeliveryExecution $deliveryExecution, AssessmentItemInterface $item): bool
    {
        try {
            $this->deliveryExecutionScorableElementValidator->validate($deliveryExecution, $item);
        } catch (ScoringEngineValidatorException $scoringEngineValidatorException) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Item `%s` will not be submitted: %s',
                    $deliveryExecution->getTenantId(),
                    $item->getIdentifier(),
                    $scoringEngineValidatorException->getMessage()
                )
            );

            return false;
        }

        return true;
    }

    private function validateTest(DeliveryExecution $deliveryExecution, AssessmentTestInterface $test): bool
    {
        try {
            $this->deliveryExecutionScorableElementValidator->validateTest($deliveryExecution, $test);
        } catch (ScoringEngineValidatorException $scoringEngineValidatorException) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Test `%s` will not be submitted: %s',
                    $deliveryExecution->getTenantId(),
                    $test->getIdentifier(),
                    $scoringEngineValidatorException->getMessage()
                )
            );

            return false;
        }

        return true;
    }

    private function validateItemSchedule(
        DeliveryExecution $deliveryExecution,
        AssessmentItemInterface $item,
        ScorableElementSchedule $scorableElementSchedule): bool{

        try {
            $this->scorableElementScheduleValidator->validate($scorableElementSchedule);
        } catch (ScoringEngineValidatorException $scoringEngineValidatorException) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Item `%s` will not be submitted to engine %s: %s',
                    $deliveryExecution->getTenantId(),
                    $item->getIdentifier(),
                    $scorableElementSchedule->getEngineName(),
                    $scoringEngineValidatorException->getMessage()
                )
            );

            return false;
        }

        return true;
    }

    private function validateTestSchedule(
        DeliveryExecution $deliveryExecution,
        AssessmentTestInterface $test,
        ScorableElementSchedule $scorableElementSchedule
    ): bool {

        try {
            $this->scorableElementScheduleValidator->validate($scorableElementSchedule);
        } catch (ScoringEngineValidatorException $scoringEngineValidatorException) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Test `%s` will not be submitted to engine %s: %s',
                    $deliveryExecution->getTenantId(),
                    $test->getIdentifier(),
                    $scorableElementSchedule->getEngineName(),
                    $scoringEngineValidatorException->getMessage()
                )
            );

            return false;
        }

        return true;
    }

    private function scoreItem(
        DeliveryExecution $deliveryExecution,
        AssessmentItemInterface $item,
        ScorableItem $scorableItem,
        string $engineName
    ): void {
        $scoringEngine = $this->scoringEngineRegistry->getScoringEngineByName($engineName);

        $this->logger->debug(
            sprintf(
                '[T:%s] Item `%s` will be sent to `%s`',
                $deliveryExecution->getTenantId(),
                $item->getIdentifier(),
                get_class($scoringEngine)
            )
        );

        $scoringEngine->score($deliveryExecution, $item, $scorableItem);

        if(!isset($this->submittedItems[$scorableItem->getId()])) {
            $this->submittedItems[$scorableItem->getId()] = $scorableItem;
        }
    }

    private function scoreTest(
        DeliveryExecution $deliveryExecution,
        AssessmentTestInterface $test,
        ScorableTest $scorableTest,
        string $engineName): void
    {
        $scoringEngine = $this->scoringEngineRegistry->getScoringEngineByName($engineName);

        $this->logger->debug(
            sprintf(
                '[T:%s] Test `%s` will be sent to `%s`',
                $deliveryExecution->getTenantId(),
                $test->getIdentifier(),
                get_class($scoringEngine)
            )
        );

        $scoringEngine->scoreTest($deliveryExecution, $scorableTest);

        if(!isset($this->submittedTests[$scorableTest->getId()])) {
            $this->submittedTests[$scorableTest->getId()] = $scorableTest;
        }
    }

    private function sendResponses(DeliveryExecution $deliveryExecution): void
    {
        if (
            !$this->canBeScoredOnItemLevel($deliveryExecution) &&
            !$this->canBeScoredOnTestLevel($deliveryExecution)
        ) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Delivery Execution `%s` has nothing sent',
                    $deliveryExecution->getTenantId(),
                    $deliveryExecution->getTaoIdentifier()
                )
            );

            return;
        }

        try {
            $this->scoringEnginesFlusher->flushResponses();
        } catch (Throwable $throwable) {
            throw DeliveryExecutionSubmitterException::flushingScoringEngine($throwable);
        }
    }

    private function resetScorableItem(): void
    {
        foreach ($this->submittedItems as $scorableItem) {

            /** @var ScorableElementSchedule $scorableElementSchedule */
            foreach ($scorableItem->getScorableElementSchedules() as $scorableElementSchedule) {
                if($scorableElementSchedule->getStatus() === $scorableElementSchedule::STATUS_PENDING) {
                    continue 2;
                }
            }
            $scorableItem->setStatus(ScorableItem::STATUS_PENDING);
        }
    }

    private function resetScorableTest(): void
    {
        foreach ($this->submittedTests as $submittedTest) {

            /** @var ScorableElementSchedule $scorableElementSchedule */
            foreach ($submittedTest->getScorableElementSchedules() as $scorableElementSchedule) {
                if($scorableElementSchedule->getStatus() === $scorableElementSchedule::STATUS_PENDING) {
                    continue 2;
                }
            }
            $submittedTest->setStatus(ScorableTest::STATUS_PENDING);
        }
    }

    private function updateDeliveryExecution(DeliveryExecution $deliveryExecution): void
    {
        $this->deliveryExecutionStorer->store($deliveryExecution);

        if (
            (
                $deliveryExecution->isTestLevelScorable() &&
                0 === $this->scorableTestRepository->countByStatusSchedule($deliveryExecution)
            ) || (
                $deliveryExecution->isItemLevelScorable() &&
                0 === $this->scorableItemRepository->countByStatusSchedule($deliveryExecution))
        )
        {
            $this->deliveryExecutionStatusUpdater->updateStatusToSent($deliveryExecution);

            return;
        }

        $this->deliveryExecutionStatusUpdater->updateStatusToPending($deliveryExecution);
    }

    private function canBeScoredOnTestLevel(DeliveryExecution $deliveryExecution): bool
    {
        return ($deliveryExecution->isTestLevelScorable() && 0 !== count($this->submittedTests));
    }

    private function canBeScoredOnItemLevel(DeliveryExecution $deliveryExecution): bool
    {
        return ($deliveryExecution->isItemLevelScorable() && 0 !== count($this->submittedItems));
    }
}
