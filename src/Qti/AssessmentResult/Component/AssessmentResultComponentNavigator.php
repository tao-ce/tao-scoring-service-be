<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Component;

use qtism\data\results\AssessmentResult;
use qtism\data\results\ItemResult;
use qtism\data\results\ItemVariable;
use qtism\data\results\ResultOutcomeVariable;
use qtism\data\results\ResultResponseVariable;
use qtism\data\state\ValueCollection;

class AssessmentResultComponentNavigator
{
    private $traceVariableIdentifierPatterns = [
        '~^leave-fullscreen-prohibited~',
        '~^focus-lost-prohibited~',
    ];

    /** @return ResultOutcomeVariable[] */
    public function findAllResultOutcomeVariables(
        AssessmentResult $assessmentResult,
        bool $skipTraceVariables = true
    ): array {
        $collection = [];

        $testVariables = $assessmentResult->getTestResult()->getItemVariables() ?? [];

        foreach ($testVariables as $testVariable) {
            $identifier = $this->getVariableId($testVariable);

            if (!$testVariable instanceof ResultOutcomeVariable) {
                continue;
            }

            if ($skipTraceVariables && $this->isTraceVariableIdentifier($identifier)) {
                continue;
            }

            $collection[$identifier] = $testVariable;
        }

        return $collection;
    }

    /** @return ItemResult[] */
    public function findAllItemResults(AssessmentResult $assessmentResult): array
    {
        $collection = [];

        foreach ($assessmentResult->getItemResults() as $itemResult) {
            $itemId = $this->getItemId($itemResult);

            // if multiple item results with same ID exist, pick the latest one
            if (isset($collection[$this->getItemId($itemResult)])) {
                $itemResult = $this->getLatestItem($itemResult, $collection[$itemId]);
            }

            $collection[$itemId] = $itemResult;
        }

        return $collection;
    }

    public function findItemResultById(string $itemId, AssessmentResult $assessmentResult): ?ItemResult
    {
        return $this->findAllItemResults($assessmentResult)[$itemId] ?? null;
    }

    /**
     * @return ResultOutcomeVariable[]
     */
    public function findAllItemResultOutcomeVariables(ItemResult $itemResult): array
    {
        return $this->findAllItemVariablesOfType($itemResult, ResultOutcomeVariable::class);
    }

    /**
     * @return ResultResponseVariable[]
     */
    public function findAllItemResultResponseVariables(ItemResult $itemResult): array
    {
        return $this->findAllItemVariablesOfType($itemResult, ResultResponseVariable::class);
    }

    /**
     * @return ItemVariable[]
     */
    private function findAllItemVariablesOfType(ItemResult $itemResult, string $type): array
    {
        $collection = [];

        foreach ($itemResult->getItemVariables() as $itemVariable) {
            if ($itemVariable instanceof $type) {
                $collection[$this->getVariableId($itemVariable)] = $itemVariable;
            }
        }

        return $collection;
    }

    public function findResultOutcomeVariableById(string $variableId, ItemResult $itemResult): ?ResultOutcomeVariable
    {
        return $this->findAllItemResultOutcomeVariables($itemResult)[$variableId] ?? null;
    }

    public function getItemId(ItemResult $itemResult): string
    {
        return (string)$itemResult->getIdentifier()->getValue();
    }

    public function getVariableId(ItemVariable $variable): string
    {
        return (string)$variable->getIdentifier()->getValue();
    }

    public function getOutcomeVariableStringValue(ResultOutcomeVariable $testResultVariable): string
    {
        return $this->getVariableStringValues($testResultVariable->getValues());
    }

    public function getResponseVariableStringValue(ResultResponseVariable $testResultResponseVariable): string
    {
        return $this->getVariableStringValues($testResultResponseVariable->getCandidateResponse()->getValues());
    }

    private function getVariableStringValues(?ValueCollection $valuesCollection): string
    {
        if ($valuesCollection && $valuesCollection->count() > 0) {
            return (string)$valuesCollection[0]->getValue();
        }

        return '';
    }

    private function isTraceVariableIdentifier(string $identifier): bool
    {
        foreach ($this->traceVariableIdentifierPatterns as $pattern) {
            if (preg_match($pattern, $identifier)) {
                return true;
            }
        }

        return false;
    }

    private function getLatestItem(ItemResult $itemResult1, ItemResult $itemResult2): ItemResult
    {
        return $itemResult1->getDatestamp() > $itemResult2->getDatestamp()
            ? $itemResult1
            : $itemResult2;
    }
}
