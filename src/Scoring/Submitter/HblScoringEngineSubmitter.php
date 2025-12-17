<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Submitter;

use App\Domain\Entity\DeliveryExecution;
use App\Factory\ScorableItemFactory;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\Loader\AssessmentTestLoaderInterface;
use App\Repository\DeliveryExecutionRepository;
use App\Scoring\Engine\HblScoringEngine;
use App\Scoring\Engine\ScoringEngineInterface;
use App\Scoring\Exception\HblScoringEngineSubmitterException;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Registry\ScoringEngineRegistry;
use Psr\Log\LoggerInterface;
use Throwable;

final class HblScoringEngineSubmitter implements ScoringEngineSubmitterInterface
{
    public const TYPE_DELIVERY = 'delivery';
    public const TYPE_DELIVERY_EXECUTION = 'delivery_execution';

    private DeliveryExecutionRepository $deliveryExecutionRepository;
    private ScoringEngineRegistry $scoringEngineRegistry;
    private AssessmentTestLoaderInterface $assessmentTestLoader;
    private ScorableItemFactory $scorableItemFactory;
    private LoggerInterface $logger;

    public function __construct(
        DeliveryExecutionRepository $deliveryExecutionRepository,
        ScoringEngineRegistry $scoringEngineRegistry,
        AssessmentTestLoaderInterface $assessmentTestLoader,
        ScorableItemFactory $scorableItemFactory,
        LoggerInterface $logger
    ) {
        $this->deliveryExecutionRepository = $deliveryExecutionRepository;
        $this->scoringEngineRegistry = $scoringEngineRegistry;
        $this->assessmentTestLoader = $assessmentTestLoader;
        $this->scorableItemFactory = $scorableItemFactory;
        $this->logger = $logger;
    }

    public function submitResponsesFrom(
        array $taoIdentifiers,
        ?string $type = null,
        string $status = DeliveryExecution::STATUS_PENDING
    ): void {
        $deliveryExecutions = $this->getDeliveryExecutions($taoIdentifiers, $type, $status);

        foreach ($deliveryExecutions as $deliveryExecution) {
            $this->scoreDeliveryExecution($deliveryExecution);
        }

        $this->getHblScoringEngine()->flushResponses();
    }

    /**
     * @return DeliveryExecution[]
     */
    private function getDeliveryExecutions(
        array $taoIdentifiers,
        ?string $type,
        string $status
    ): array {
        if ($type === self::TYPE_DELIVERY) {
            return $this->deliveryExecutionRepository->findAllByStatusDeliveryTaoIdentifier(
                $status,
                $taoIdentifiers
            );
        }

        if ($type === self::TYPE_DELIVERY_EXECUTION) {
            return $this->deliveryExecutionRepository->findAllByStatusTaoIdentifier(
                $status,
                $taoIdentifiers
            );
        }

        return $this->deliveryExecutionRepository->findByStatus($status);
    }

    private function scoreDeliveryExecution(DeliveryExecution $deliveryExecution): void
    {
        $delivery = $deliveryExecution->getDelivery();
        $items = $this->getItems($delivery->getTaoIdentifier());

        foreach ($items as $item) {
            $this->scoreItem($deliveryExecution, $item);
        }
    }

    /**
     * @return AssessmentItemInterface[]
     */
    private function getItems(string $taoDeliveryId): array
    {
        try {
            return $this->assessmentTestLoader->loadByDeliveryId($taoDeliveryId)->getItems();
        } catch (Throwable $throwable) {
            $this->logger->warning(
                sprintf(
                    'Unable to obtain items of delivery `%s`: %s',
                    $taoDeliveryId,
                    $throwable->getMessage()
                )
            );
        }

        return [];
    }

    private function scoreItem(DeliveryExecution $deliveryExecution, AssessmentItemInterface $item): void
    {
        $scoringEngine = $this->getHblScoringEngine();
        
        if(!$scoringEngine->supports($item)) {
            $this->logger->warning(
                sprintf(
                    'Item `%s` of delivery execution `%s` is not supported by: %s',
                    $item->getIdentifier(),
                    $deliveryExecution->getTaoIdentifier(),
                    $scoringEngine->getName()
                )
            );
            
            return;
        }
    
        $scorableItem = $this->scorableItemFactory->createFromItem($item);
        $scoringEngine->score($deliveryExecution, $item, $scorableItem);
    }

    private function getHblScoringEngine(): ScoringEngineInterface
    {
        $hblScoringEngine = $this->scoringEngineRegistry->getHblScoringEngine();
        if (null === $hblScoringEngine) {
            throw HblScoringEngineSubmitterException::unableToFindScoringEngine();
        }

        return $hblScoringEngine;
    }
}
