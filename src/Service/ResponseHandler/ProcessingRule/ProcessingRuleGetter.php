<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ResponseHandler\ProcessingRule;

use App\Domain\Collection\GroupProcessingRule;
use App\Domain\Collection\ProcessingRules;
use App\Domain\Collection\ScheduleProcessingRulesCollection;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\ProcessingRuleGetterException;
use App\Domain\ValueObject\ResponseHandler\EngineProcessingRule;
use App\Factory\ProcessingRulesFactory;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Scoring\Collection\ScoringEnginesCollection;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Service\ResponseHandler\ResponseHandlerGetter;
use Throwable;

class ProcessingRuleGetter
{
    private ResponseHandlerGetter $responseHandlerGetter;
    private ProcessingRulesFactory $processingRulesFactory;
    private ScoringEngineRegistry $scoringEngineRegistry;

    public function __construct(
        ResponseHandlerGetter $responseHandlerGetter,
        ProcessingRulesFactory $processingRulesFactory,
        ScoringEngineRegistry $scoringEngineRegistry
    ) {
        $this->responseHandlerGetter = $responseHandlerGetter;
        $this->processingRulesFactory = $processingRulesFactory;
        $this->scoringEngineRegistry = $scoringEngineRegistry;
    }

    public function getScheduleProcessingRulesFromItem(
        DeliveryExecution $deliveryExecution,
        AssessmentItemInterface $item
    ): ScheduleProcessingRulesCollection {

        $processingRules = $this->getProcessingRules($deliveryExecution);
        $scoringEngines = $this->scoringEngineRegistry->getScoringEnginesForItem($item);

        return $this->getScheduleProcessingRules($processingRules, $scoringEngines);
    }

    public function getScheduleProcessingRulesFromTest(
        DeliveryExecution $deliveryExecution,
        AssessmentTestInterface $test,
    ): ScheduleProcessingRulesCollection {

        $processingRules = $this->getProcessingRules($deliveryExecution);
        $scoringEngines = $this->scoringEngineRegistry->getScoringEnginesForTest($test);

        return $this->getScheduleProcessingRules($processingRules, $scoringEngines);
    }

    private function getProcessingRules(DeliveryExecution $deliveryExecution): ProcessingRules
    {
        try {
            $delivery = $deliveryExecution->getDelivery();
            $responseHandler = $this->responseHandlerGetter->getByDeliveryAndTenant(
                $delivery,
                $delivery->getTenantId()
            );
        } catch (Throwable $throwable) {
            throw ProcessingRuleGetterException::fromPrevious($throwable);
        }

        $processingRules = $this->processingRulesFactory->createFromArray($responseHandler->getProcessingRules());
        if ($processingRules->isEmpty()) {
            throw ProcessingRuleGetterException::unableToGetProcessingRules();
        }

        return $processingRules;
    }

    private function getScheduleProcessingRules(
        ProcessingRules $processingRules,
        ScoringEnginesCollection $scoringEngines
    ): ScheduleProcessingRulesCollection {

        $validGroupProcessingRules = $this->getValidGroupsFromRules($processingRules, $scoringEngines);

        if (empty($validGroupProcessingRules)) {
            throw ProcessingRuleGetterException::unableToGetEnginesProcessingRules();
        }

        $scheduleProcessingRulesCollection = new ScheduleProcessingRulesCollection();

        /** @var GroupProcessingRule $processingRule */
        foreach ($validGroupProcessingRules as $groupName => $processingRule) {
            $scheduleProcessingRule = $processingRule->getScheduleProcessingRule();

            if (null !== $scheduleProcessingRule && $scheduleProcessingRule->isEmpty()) {
                $scheduleProcessingRule = null;
            }
            $scheduleProcessingRulesCollection->set($groupName, $scheduleProcessingRule);
        }

        return $scheduleProcessingRulesCollection;
    }

    private function getValidGroupsFromRules(
        ProcessingRules $processingRules,
        ScoringEnginesCollection $scoringEngines
    ): array {

        $groups = [];

        foreach ($processingRules->getAll() as $groupProcessingRule) {
            $engineProcessingRule = $groupProcessingRule->getEngineProcessingRule();
            if ($engineProcessingRule && $this->validateEngines($scoringEngines, $engineProcessingRule)) {
                $groups[$engineProcessingRule->getValue()] = $groupProcessingRule;
            }
        }

        return $groups;
    }

    private function validateEngines(
        ScoringEnginesCollection $scoringEngines,
        EngineProcessingRule $engineProcessingRule
    ): bool {
        foreach ($scoringEngines->getAll() as $scoringEngine) {
            if ($scoringEngine->isValidEngineProcessingRule($engineProcessingRule)) {
                return true;
            }
        }

        return false;
    }
}
