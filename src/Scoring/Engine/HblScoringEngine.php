<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Engine;

use App\Domain\Entity\Delivery;
use App\Domain\ValueObject\ResponseHandler\EngineProcessingRule;
use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\Model\Component;
use App\Scoring\Component\ComponentIdentifiersGetter;
use App\Scoring\Factory\ScorableDeliveryCollectionFactoryInterface;
use App\Scoring\Factory\ScorableDeliveryExecutionCollectionFactoryInterface;
use App\Scoring\Flusher\ScoringEngineFlusherInterface;
use OAT\Library\GraderMessengerBridge\Interface\ScoringEngineNameInterface;

class HblScoringEngine extends ScoringEngine
{
    private ComponentIdentifiersGetter $componentIdentifiersGetter;

    public function __construct(
        ScorableDeliveryCollectionFactoryInterface $deliveryCollectionFactory,
        ScorableDeliveryExecutionCollectionFactoryInterface $deliveryExecutionCollectionFactory,
        ScoringEngineFlusherInterface $flusher,
        ComponentIdentifiersGetter $componentIdentifiersGetter
    ) {
        parent::__construct($deliveryCollectionFactory, $deliveryExecutionCollectionFactory, $flusher);

        $this->componentIdentifiersGetter = $componentIdentifiersGetter;
    }

    public function getName(): string
    {
        return ScoringEngineNameInterface::NAME_HBL;
    }

    public function supports(AssessmentItemInterface $item): bool
    {
        return $item->isScoredByExternalMachine() && $this->hasSupportedComponentIdentifier($item);
    }

    public function supportsTest(AssessmentTestInterface $test): bool
    {
        return false;
    }
    
    private function hasSupportedComponentIdentifier(AssessmentItemInterface $item): bool
    {
        foreach ($this->componentIdentifiersGetter->getComponentIdentifiers() as $componentIdentifier) {
            if ($item->hasComponentByIdentifier($componentIdentifier)) {
                return true;
            }
        }
    
        return false;
    }

    public function isValidEngineProcessingRule(EngineProcessingRule $engineProcessingRule): bool
    {
        return $engineProcessingRule->isValueHbl() || $engineProcessingRule->isValueAny();
    }

    public function validateResponse(AssessmentItemInterface $item, AssessmentResponse $response): bool
    {
        if(!$item->isScoredByExternalMachine()) {
            return false;
        }
        
        foreach ($item->getComponents() as $component) {
            if ($this->validateComponentResponse($component, $response)) {
                return true;
            }
        }

        return false;
    }

    private function validateComponentResponse(Component $component, AssessmentResponse $response): bool
    {
        $componentIdentifiers = $this->componentIdentifiersGetter->getComponentIdentifiers();
        if (!in_array($component->getQtiClassName(), $componentIdentifiers)) {
            return false;
        }

        return $component->getResponseIdentifier() === $response->getIdentifier();
    }
}
