<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Render;

use App\Domain\Entity\DeliveryExecution;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Update\Model\ItemResultUpdate;
use App\Qti\AssessmentResult\Update\Model\OutcomeVariableUpdate;
use App\Qti\AssessmentResult\Update\Model\TestResultUpdate;
use DateTimeInterface;

class UpdateResultJsonRenderer
{
    private const SESSION_STATUS_FINAL = 'final';

    public function render(AssessmentResultUpdate $resultUpdate, DeliveryExecution $deliveryExecution): string
    {
        $result = [
            'contextSourcedId' => $deliveryExecution->getTaoIdentifier(),
            'userId' => $deliveryExecution->getTaoTestTakerIdentifier(),
            'deliveryId' => $deliveryExecution->getDelivery()->getTaoIdentifier(),
            'scorersIds' => $resultUpdate->getScorersIds(),
            'testResult' => $this->renderTestResult($resultUpdate->getTestResult()),
            'itemResult' => array_map([$this, 'renderItemResult'], $resultUpdate->getItemResults())
        ];

        return json_encode(['assessmentResult' => $result]);
    }

    private function renderTestResult(TestResultUpdate $testResultUpdate = null): array
    {
        if (null === $testResultUpdate) {
            return [];
        }

        return [
            'datestamp' => $this->renderDatestamp($testResultUpdate->getDatestamp()),
            'identifier' => $testResultUpdate->getIdentifier(),
            'outcomeVariable' => array_map([$this, 'renderOutcomeVariable'], $testResultUpdate->getOutcomeVariables())
        ];
    }

    private function renderItemResult(ItemResultUpdate $itemResultUpdate): array
    {
        return [
            'datestamp' => $this->renderDatestamp($itemResultUpdate->getDatestamp()),
            'identifier' => $itemResultUpdate->getIdentifier(),
            'sessionStatus' => self::SESSION_STATUS_FINAL,
            'scorerId' => $itemResultUpdate->getScorerId(),
            'outcomeVariable' => array_map([$this, 'renderOutcomeVariable'], $itemResultUpdate->getOutcomeVariables())
        ];
    }

    private function renderOutcomeVariable(OutcomeVariableUpdate $outcomeVariableUpdate): array
    {
        return [
            'baseType' => $outcomeVariableUpdate->getBaseType(),
            'cardinality' => $outcomeVariableUpdate->getCardinality(),
            'identifier' => $outcomeVariableUpdate->getIdentifier(),
            'value' => $outcomeVariableUpdate->getValue()
        ];
    }

    private function renderDatestamp(DateTimeInterface $dateTime): string
    {
        return $dateTime->format('Y-m-d\TH:i:s.u');
    }
}
