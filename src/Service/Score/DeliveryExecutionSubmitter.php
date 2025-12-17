<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Score;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableItemSchedule;
use App\Domain\Exception\DeliveryExecutionSubmitterException;
use App\Domain\Exception\ScoringEngineValidatorException;
use App\Gateway\AssessmentResultDownloadGatewayInterface;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;
use App\Repository\ScorableItemRepository;
use App\Scoring\Flusher\ScoringEnginesFlusherInterface;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Service\Assessment\AssessmentItemsGetter;
use App\Service\DeliveryExecution\DeliveryExecutionStatusUpdater;
use App\Service\DeliveryExecution\DeliveryExecutionStorer;
use Psr\Log\LoggerInterface;
use Throwable;

class DeliveryExecutionSubmitter
{
    private AssessmentResultDownloadGatewayInterface $assessmentResultDownloadGateway;
    private AssessmentItemsGetter $assessmentItemsGetter;
    private ScoringEngineRegistry $scoringEngineRegistry;
    private ScoringEnginesFlusherInterface $scoringEnginesFlusher;
    private DeliveryExecutionScorableItemValidator $deliveryExecutionScorableItemValidator;
    private ScorableItemScheduleValidator $scorableItemScheduleValidator;
    private DeliveryExecutionStorer $deliveryExecutionStorer;
    private DeliveryExecutionStatusUpdater $deliveryExecutionStatusUpdater;
    private ScorableItemRepository $scorableItemRepository;
    private LoggerInterface $logger;

    /** @var ScorableItem[] */
    private array $submittedItems = [];

    public function __construct(
        AssessmentResultDownloadGatewayInterface $assessmentResultDownloadGateway,
        AssessmentItemsGetter $assessmentItemsGetter,
        ScoringEngineRegistry $scoringEngineRegistry,
        ScoringEnginesFlusherInterface $scoringEnginesFlusher,
        DeliveryExecutionScorableItemValidator $deliveryExecutionScorableItemValidator,
        ScorableItemScheduleValidator $scorableItemScheduleValidator,
        DeliveryExecutionStorer $deliveryExecutionStorer,
        DeliveryExecutionStatusUpdater $deliveryExecutionStatusUpdater,
        ScorableItemRepository $scorableItemRepository,
        LoggerInterface $logger
    ) {
        $this->assessmentResultDownloadGateway = $assessmentResultDownloadGateway;
        $this->assessmentItemsGetter = $assessmentItemsGetter;
        $this->scoringEngineRegistry = $scoringEngineRegistry;
        $this->scoringEnginesFlusher = $scoringEnginesFlusher;
        $this->deliveryExecutionScorableItemValidator = $deliveryExecutionScorableItemValidator;
        $this->scorableItemScheduleValidator = $scorableItemScheduleValidator;
        $this->deliveryExecutionStorer = $deliveryExecutionStorer;
        $this->deliveryExecutionStatusUpdater = $deliveryExecutionStatusUpdater;
        $this->scorableItemRepository = $scorableItemRepository;
        $this->logger = $logger;
    }

    public function submit(DeliveryExecution $deliveryExecution): void
    {
        $itemCollection = $this->getItemCollectionFrom($deliveryExecution);
        foreach ($itemCollection->getItems() as $item) {
            if ($this->validateItem($deliveryExecution, $item)) {
                
                $scorableItem = $deliveryExecution->getScorableItemById($item->getIdentifier());
                
                /** @var ScorableItemSchedule $scorableItemSchedule */
                foreach($scorableItem->getScorableItemSchedules() as $scorableItemSchedule) {
                    if($this->validateItemSchedule($deliveryExecution, $item, $scorableItemSchedule)) {
                        $this->scoreItem(
                            $deliveryExecution,
                            $item,
                            $scorableItem,
                            $scorableItemSchedule->getEngineName());
    
                        $scorableItemSchedule->setStatus(ScorableItemSchedule::STATUS_SENT);
                    }
                }
            }
        }

        $this->sendResponses($deliveryExecution);
        $this->resetScorableItem();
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

    private function validateItem(DeliveryExecution $deliveryExecution, AssessmentItemInterface $item): bool
    {
        try {
            $this->deliveryExecutionScorableItemValidator->validate($deliveryExecution, $item);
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
    
    private function validateItemSchedule(
        DeliveryExecution $deliveryExecution,
        AssessmentItemInterface $item,
        ScorableItemSchedule $scorableItemSchedule): bool{
        
        try {
            $this->scorableItemScheduleValidator->validate($scorableItemSchedule);
        } catch (ScoringEngineValidatorException $scoringEngineValidatorException) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Item `%s` will not be submitted to engine %s: %s',
                    $deliveryExecution->getTenantId(),
                    $item->getIdentifier(),
                    $scorableItemSchedule->getEngineName(),
                    $scoringEngineValidatorException->getMessage()
                )
            );
    
            return false;
        }
        
        return true;
    }

    private function scoreItem(DeliveryExecution $deliveryExecution, AssessmentItemInterface $item, ScorableItem $scorableItem, string $engineName): void
    {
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

    private function sendResponses(DeliveryExecution $deliveryExecution): void
    {
        if (0 === count($this->submittedItems)) {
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
            
            /** @var ScorableItemSchedule $scorableItemSchedule */
            foreach ($scorableItem->getScorableItemSchedules() as $scorableItemSchedule) {
                if($scorableItemSchedule->getStatus() === $scorableItemSchedule::STATUS_PENDING) {
                    continue 2;
                }
            }
            $scorableItem->setStatus(ScorableItem::STATUS_PENDING);
        }
    }

    private function updateDeliveryExecution(DeliveryExecution $deliveryExecution): void
    {
        $this->deliveryExecutionStorer->store($deliveryExecution);

        if (0 === $this->scorableItemRepository->countByStatusSchedule($deliveryExecution)) {
            $this->deliveryExecutionStatusUpdater->updateStatusToSent($deliveryExecution);
            return;
        }

        $this->deliveryExecutionStatusUpdater->updateStatusToPending($deliveryExecution);
    }
}
