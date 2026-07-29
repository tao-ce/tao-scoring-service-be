<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\DeliveryExecution;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Update\Model\ItemResultUpdate;
use App\Qti\AssessmentResult\Update\Model\OutcomeVariableUpdate;
use App\Qti\AssessmentResult\Update\Model\TestResultUpdate;
use Carbon\Carbon;
use OAT\Library\GraderMessengerBridge\Message\ManualResultsMessage;
use OAT\Library\GraderMessengerBridge\Model\ItemResult;
use OAT\Library\GraderMessengerBridge\Model\OutcomeVariable;
use OAT\Library\GraderMessengerBridge\Model\TestResult;

class ManualResultsMessageFactory
{
    private const SESSION_STATUS_FINAL = 'final';
    public function createMessage(
        AssessmentResultUpdate $resultUpdate,
        DeliveryExecution $deliveryExecution,
        ?AssessmentResultUpdate $oldResultUpdate,
    ): ManualResultsMessage
    {
        return new ManualResultsMessage(
            $deliveryExecution->getTaoIdentifier(),
            $deliveryExecution->getDelivery()->getTaoIdentifier(),
            $deliveryExecution->getTaoTestTakerIdentifier(),
            $resultUpdate->getScorersIds(),
            $this->createTestResult($resultUpdate->getTestResult()),
            $this->createItemsResults($resultUpdate->getItemResults()),
            $deliveryExecution->getLocale(),
            $oldResultUpdate ? $this->createTestResult($oldResultUpdate->getTestResult()) : null,
            $oldResultUpdate ? $this->createItemsResults($oldResultUpdate->getItemResults()) : null,
        );
    }
    private function createTestResult(TestResultUpdate $testResultUpdate = null): ?TestResult
    {
        if(null === $testResultUpdate) {
            return null;
        }
        
        return new TestResult(
            $testResultUpdate->getIdentifier(),
            Carbon::instance($testResultUpdate->getDatestamp()),
            array_map([$this, 'createOutcomeVariable'], $testResultUpdate->getOutcomeVariables()),
        );
    }
    
    private function createItemsResults(array $itemResults): array
    {
        return array_map([$this, 'createItemResult'], $itemResults);
    }
    private function createItemResult(ItemResultUpdate $itemResultUpdate): ItemResult
    {
        return new ItemResult(
            $itemResultUpdate->getIdentifier(),
            Carbon::instance($itemResultUpdate->getDatestamp()),
            self::SESSION_STATUS_FINAL,
            $itemResultUpdate->getScorerId(),
            array_map([$this, 'createOutcomeVariable'], $itemResultUpdate->getOutcomeVariables())
        );
    }
    
    private function createOutcomeVariable(OutcomeVariableUpdate $outcomeVariableUpdate): OutcomeVariable
    {
        return new OutcomeVariable(
            $outcomeVariableUpdate->getBaseType(),
            $outcomeVariableUpdate->getCardinality(),
            $outcomeVariableUpdate->getIdentifier(),
            $outcomeVariableUpdate->getValue());
    }
}
