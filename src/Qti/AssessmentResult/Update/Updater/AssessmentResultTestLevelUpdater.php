<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Updater;

use App\Domain\Entity\DeliveryExecution;
use App\Qti\AssessmentResult\Component\AssessmentResultComponentNavigator;
use App\Qti\AssessmentResult\Update\Factory\ResultOutcomeVariableUpdateFactory;
use App\Qti\AssessmentResult\Update\Factory\ResultProcessingEngineFactory;
use App\Qti\AssessmentResult\Update\Factory\ResultProcessingStateFactory;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Update\Model\TestResultUpdate;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use qtism\common\datatypes\QtiFloat;
use qtism\data\results\AssessmentResult;
use qtism\runtime\common\OutcomeVariable;

class AssessmentResultTestLevelUpdater
{
    private const LTI_OUTCOME_VARIABLE_ID = 'LtiOutcome';
    private const SCORE_RATIO_VARIABLE_ID = 'SCORE_RATIO';
    private const SCORE_RATIO_WEIGHTED_VARIABLE_ID = 'SCORE_RATIO_WEIGHTED';

    /** @var AssessmentResultComponentNavigator */
    private $resultComponentNavigator;

    /** @var ResultProcessingStateFactory */
    private $stateFactory;

    /** @var ResultProcessingEngineFactory */
    private $engineFactory;

    /** @var ResultOutcomeVariableUpdateFactory */
    private $resultOutcomeVariableUpdateFactory;

    public function __construct(
        AssessmentResultComponentNavigator $resultComponentNavigator,
        ResultProcessingStateFactory $stateFactory,
        ResultProcessingEngineFactory $engineFactory,
        ResultOutcomeVariableUpdateFactory $resultOutcomeVariableUpdateFactory
    ) {
        $this->stateFactory = $stateFactory;
        $this->engineFactory = $engineFactory;
        $this->resultComponentNavigator = $resultComponentNavigator;
        $this->resultOutcomeVariableUpdateFactory = $resultOutcomeVariableUpdateFactory;
    }

    public function update(
        DeliveryExecution $deliveryExecution,
        AssessmentTestInterface $assessmentTest,
        AssessmentResult $assessmentResult,
        AssessmentResultUpdate $assessmentResultUpdate,
        bool $isAppeal = false,
    ): void {
        $testResultUpdate = new TestResultUpdate($assessmentTest->getId());
        $assessmentResultUpdate->setTestResult($testResultUpdate);

        if (null === $assessmentTest->getOutcomeProcessing()) {
            return;
        }

        $state = $this->stateFactory->createStateComponent($assessmentTest, $assessmentResult);
        $this->engineFactory->createEngine($assessmentTest->getOutcomeProcessing(), $state)->process();

        $testResultVariables = $this->resultComponentNavigator->findAllResultOutcomeVariables($assessmentResult);
        $scorableTest = $deliveryExecution->getScorableTest();

        foreach ($testResultVariables as $variableId => $testResultVariable) {
            /** @var OutcomeVariable $stateVariable */
            $stateVariable = $state->getVariable($variableId);
            if (null === $stateVariable) {
                continue;
            }

            if ($deliveryExecution->isTestLevelScorable() && null !== $scorableTest) {
                $testOutcomeDeclarationValue =
                    $isAppeal
                        ? $scorableTest->getAppealOutcomeDeclarationValueById($variableId)
                        : $scorableTest->getOutcomeDeclarationValueById($variableId)
                ;

                if (null !== $testOutcomeDeclarationValue) {
                    $stateVariable->setValue(new QtiFloat((float) $testOutcomeDeclarationValue));
                }
            }

            $originalValue = $this->resultComponentNavigator->getOutcomeVariableStringValue($testResultVariable);
            $stateValue = (string)$stateVariable->getValue();

            // Add to update XML only variable with updated values
            if ($originalValue !== $stateValue) {
                $variableUpdate = $this->resultOutcomeVariableUpdateFactory->createFromOutcomeVariable($stateVariable);
                $testResultUpdate->addOutcomeVariable($variableUpdate);
            }
        }

        // LtiOutcome variable is not the part of the QTI standard, it's used for convenience
        // to always keep the final test result in the variable with the same name
        // independent on any outcome processing rules
        if ($state->getVariable(self::LTI_OUTCOME_VARIABLE_ID)) {
            // depending on whether weights are used or not, we should explicitly set the value of LtiOutcome variable,
            // by copying it either from SCORE_RATIO_WEIGHTED or SCORE_RATIO variable
            $scoreRatioVariable =
                $state->getVariable(self::SCORE_RATIO_WEIGHTED_VARIABLE_ID) ??
                $state->getVariable(self::SCORE_RATIO_VARIABLE_ID) ??
                null;

            if (null === $scoreRatioVariable) {
                return;
            }

            $ltiOutcomeVariableUpdate = $this->resultOutcomeVariableUpdateFactory->createFloatOutcomeVariable(
                (string)$scoreRatioVariable->getValue(),
                self::LTI_OUTCOME_VARIABLE_ID
            );
            $testResultUpdate->addOutcomeVariable($ltiOutcomeVariableUpdate);
        }
    }
}
