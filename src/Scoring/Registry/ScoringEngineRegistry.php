<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Registry;

use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Collection\AssessmentTestCollection;
use App\Scoring\Collection\ScoringEnginesCollection;
use App\Scoring\Engine\HblScoringEngine;
use App\Scoring\Engine\ScoringEngineInterface;
use App\Scoring\Exception\ScoringEngineNotFoundException;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Exception\UnprocessableTestException;
use Throwable;

class ScoringEngineRegistry
{
    /** @var ScoringEngineInterface[] */
    private $scoringEngines;

    /** @param ScoringEngineInterface[] $scoringEngines */
    public function __construct(iterable $scoringEngines = [])
    {
        $this->scoringEngines = $scoringEngines;
    }

    /**
     * @returns ScoringEngineInterface[]
     */
    public function getAvailableScoringEngines(): array
    {
        $result = [];

        foreach ($this->scoringEngines as $scoringEngine) {
            $result[$scoringEngine->getName()] = $scoringEngine;
        }

        return $result;
    }

    public function getHblScoringEngine(): ?ScoringEngineInterface
    {
        foreach ($this->scoringEngines as $scoringEngine) {
            if ($scoringEngine instanceof HblScoringEngine) {
                return $scoringEngine;
            }
        }

        return null;
    }

    public function hasScoringEngineForName(string $engine): bool
    {
        $availableScoringEngines = $this->getAvailableScoringEngines();

        return isset($availableScoringEngines[$engine]);
    }
    
    /**
     * @throws ScoringEngineNotFoundException
     */
    public function getScoringEngineByName(string $engineName): ScoringEngineInterface
    {
        $availableScoringEngines = $this->getAvailableScoringEngines();
        
        if(!isset($availableScoringEngines[$engineName])) {
            throw ScoringEngineNotFoundException::unableToFindScoringEngine($engineName);
        }
        
        return $availableScoringEngines[$engineName];
    }

    public function getEligibleEngines(AssessmentTestInterface $test): array
    {
        $eligibleScoringEngines = [];

        foreach ($this->scoringEngines as $scoringEngine) {
            $scoringEngineName = $scoringEngine->getName();

            foreach ($test->getItems() as $item) {
                if (!$scoringEngine->supports($item)) {
                    continue;
                }

                if (!in_array($scoringEngineName, $eligibleScoringEngines)) {
                    $eligibleScoringEngines[] = $scoringEngineName;
                }
            }

            if ($test->hasOutcomeDeclarations() && $scoringEngine->supportsTest($test)) {
                if (!in_array($scoringEngineName, $eligibleScoringEngines)) {
                    $eligibleScoringEngines[] = $scoringEngineName;
                }
            }
        }

        return $eligibleScoringEngines;
    }

    public function getEligibleEnginesForTests(AssessmentTestCollection $assessmentTestCollection): array
    {
        $eligibleScoringEngines = [];

        foreach ($assessmentTestCollection->getTests() as $test) {
            $eligibleScoringEngines += $this->getEligibleEngines($test);
        }

        return array_unique($eligibleScoringEngines);
    }

    /**
     * @throws UnprocessableItemException
     */
    public function getScoringEngineForItem(AssessmentItemInterface $item): ScoringEngineInterface
    {
        foreach ($this->scoringEngines as $scoringEngine) {
            if ($scoringEngine->supports($item)) {
                return $scoringEngine;
            }
        }

        throw UnprocessableItemException::scoringEngineNotFound($item->getIdentifier());
    }
    
    /**
     * @throws UnprocessableItemException
     */
    public function getScoringEnginesForItem(AssessmentItemInterface $item): ScoringEnginesCollection
    {
        $scoringEnginesForItem = [];
        foreach ($this->scoringEngines as $scoringEngine) {
            if ($scoringEngine->supports($item)) {
                $scoringEnginesForItem[] = $scoringEngine;
            }
        }
        
        if (0 === count($scoringEnginesForItem)) {
            throw UnprocessableItemException::scoringEngineNotFound($item->getIdentifier());
        }
        
        return ScoringEnginesCollection::fromArray($scoringEnginesForItem);
    }

    /**
     * @throws UnprocessableTestException
     */
    public function getScoringEnginesForTest(AssessmentTestInterface $test): ScoringEnginesCollection
    {
        $scoringEnginesForTest = [];
        /* @var ScoringEngineInterface $scoringEngine */
        foreach ($this->scoringEngines as $scoringEngine) {
            if ($scoringEngine->supportsTest($test)) {
                $scoringEnginesForTest[] = $scoringEngine;
            }
        }

        if (0 === count($scoringEnginesForTest)) {
            throw UnprocessableTestException::scoringEngineNotFound($test->getIdentifier());
        }

        return ScoringEnginesCollection::fromArray($scoringEnginesForTest);
    }

    /**
     * @throws Throwable
     */
    public function flushDeliveries(): void
    {
        foreach ($this->scoringEngines as $scoringEngine) {
            $scoringEngine->flushDeliveries();
        }
    }

    /**
     * @throws Throwable
     */
    public function flushResponses(): void
    {
        foreach ($this->scoringEngines as $scoringEngine) {
            $scoringEngine->flushResponses();
        }
    }
}
