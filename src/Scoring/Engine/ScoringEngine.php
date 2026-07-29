<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Engine;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableTest;
use App\Gateway\Exception\ScoringEngineGatewayException;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentOutcomeDeclarationInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\ScoringScale;
use App\Scoring\Exception\ScoringEngineRecoverableException;
use App\Scoring\Factory\ScorableDeliveryCollectionFactoryInterface;
use App\Scoring\Factory\ScorableDeliveryExecutionCollectionFactoryInterface;
use App\Scoring\Flusher\ScoringEngineFlusherInterface;
use App\Scoring\Model\ScorableDeliveryCollection;
use App\Scoring\Model\ScorableDeliveryExecutionCollection;
use qtism\data\state\OutcomeDeclaration;

abstract class ScoringEngine implements ScoringEngineInterface
{
    /** @var ScorableDeliveryCollection[] */
    private array $deliveryCollections = [];

    /** @var ScorableDeliveryExecutionCollection[] */
    private array $deliveryExecutionCollections = [];


    public function __construct(
        private ScorableDeliveryCollectionFactoryInterface $deliveryCollectionFactory,
        private ScorableDeliveryExecutionCollectionFactoryInterface $deliveryExecutionCollectionFactory,
        private ScoringEngineFlusherInterface $flusher
    ) { }

    public function deliver(Delivery $delivery, AssessmentItemInterface $item): void
    {
        $this
            ->getDeliveryCollection($delivery)
            ->addItem($this->buildItem($item, $delivery));
    }

    public function deliverTest(Delivery $delivery, AssessmentTestInterface $test): void
    {
        $this
            ->getDeliveryCollection($delivery)
            ->addTest($this->buildTest($test, $delivery));
    }

    /**
     * @throws ScoringEngineRecoverableException
     * @throws ScoringEngineGatewayException
     */
    public function flushDeliveries(): void
    {
        foreach ($this->deliveryCollections as $collection) {
            $this->flusher->flushDelivery($collection);
        }

        $this->deliveryCollections = [];
    }

    public function score(DeliveryExecution $deliveryExecution, AssessmentItemInterface $item, ScorableItem $scorableItem): void
    {
        $deliveryExecutionsCollection = $this->getDeliveryExecutionCollection($deliveryExecution);
        $deliveryExecutionsCollection->addQtiIdentifier($item->getIdentifier(), $item->getResponseIdentifiers());
        $deliveryExecutionsCollection->addScorableItem($scorableItem);
    }

    public function scoreTest(DeliveryExecution $deliveryExecution, ScorableTest $scorableTest): void
    {
        $deliveryExecutionsCollection = $this->getDeliveryExecutionCollection($deliveryExecution);
        $deliveryExecutionsCollection->setScorableTest($scorableTest);
    }

    /**
     * @throws ScoringEngineRecoverableException
     * @throws ScoringEngineGatewayException
     */
    public function flushResponses(): void
    {
        foreach ($this->deliveryExecutionCollections as $collection) {
            $this->flusher->flushResponses($collection);
        }

        $this->deliveryExecutionCollections = [];
    }

    protected function getDeliveryCollection(Delivery $delivery): ScorableDeliveryCollection
    {
        foreach ($this->deliveryCollections as $collection) {
            if ($collection->getDelivery() === $delivery) {
                return $collection;
            }
        }

        $collection = $this->deliveryCollectionFactory->create($delivery);
        $this->deliveryCollections[] = $collection;

        return $collection;
    }

    protected function getDeliveryExecutionCollection(DeliveryExecution $deliveryExecution): ScorableDeliveryExecutionCollection
    {
        foreach ($this->deliveryExecutionCollections as $collection) {
            if ($collection->getDeliveryExecution() === $deliveryExecution) {
                return $collection;
            }
        }

        $collection = $this->deliveryExecutionCollectionFactory->create($deliveryExecution);
        $this->deliveryExecutionCollections[] = $collection;

        return $collection;
    }

    protected function buildItem(AssessmentItemInterface $item, Delivery $delivery): array
    {
        return [
            'qtiIdentifier'         => $item->getIdentifier(),
            'title'                 => $item->getItemRef()->getTitle(),
            'outcomeDeclarations'   => $this->buildOutcomeDeclarations($item),
            'categories'            => $item->getItemRef()->getCategories()->getArrayCopy(),
            'locale'                => $item->getLocale() ?? $delivery->getDefaultLocale(),
        ];
    }

    /**
     * @return array[]
     */
    private function buildOutcomeDeclarations(AssessmentItemInterface $item): array
    {
        return array_map(
            [$this, 'mapOutcomeDeclaration'],
            array_values($item->getHumanScoredOutcomeDeclarations())
        );
    }

    protected function buildTest(AssessmentTestInterface $test, Delivery $delivery): array
    {
        return [
            'qtiIdentifier'         => $test->getIdentifier(),
            'title'                 => $test->getTitle(),
            'outcomeDeclarations'   => $this->buildTestOutcomeDeclarations($test),
            'locale'                => $test->getLocale() ?? $delivery->getDefaultLocale(),
        ];
    }

    private function buildTestOutcomeDeclarations(AssessmentTestInterface $test): array
    {
        return array_map(
            [$this, 'mapTestOutcomeDeclaration'],
            array_values($test->getHumanScoredOutcomeDeclarations())
        );
    }

    private function mapOutcomeDeclaration(OutcomeDeclaration $outcomeDeclaration): array
    {
        return [
            'qtiIdentifier' => $outcomeDeclaration->getIdentifier(),
            'interpretation' => $outcomeDeclaration->getInterpretation(),
            'longInterpretation' => html_entity_decode($outcomeDeclaration->getLongInterpretation()),
            'normalMinimum' => (int) $outcomeDeclaration->getNormalMinimum(),
            'normalMaximum' => (int) $outcomeDeclaration->getNormalMaximum(),
        ];
    }

    private function mapTestOutcomeDeclaration(AssessmentOutcomeDeclarationInterface $outcomeDeclaration): array
    {
        $return = [
            'qtiIdentifier' => $outcomeDeclaration->getIdentifier(),
            'interpretation' => $outcomeDeclaration->getInterpretation(),
            'longInterpretation' => html_entity_decode($outcomeDeclaration->getLongInterpretation()),
            'normalMinimum' => (int) $outcomeDeclaration->getNormalMinimum(),
            'normalMaximum' => (int) $outcomeDeclaration->getNormalMaximum(),
        ];

        if ($outcomeDeclaration->getScoringScale()) {
            $return['scoringScale'] = $this->mapScoringScale($outcomeDeclaration->getScoringScale());
        }

        return $return;
    }

    private function mapScoringScale(ScoringScale $scale): array
    {
        return [
            'uri' => $scale->getUri(),
            'domain' => $scale->getDomain(),
            'label' => $scale->getLabel(),
            'scale' => $scale->getScales(),
        ];
    }
}
