<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Factory;

use App\Qti\AssessmentResult\Component\AssessmentResultComponentNavigator;
use App\Qti\AssessmentResult\Update\Model\ResultProcessingState;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use qtism\data\ExtendedAssessmentItemRef;
use qtism\data\results\AssessmentResult;
use qtism\data\results\ResultOutcomeVariable;
use qtism\runtime\common\OutcomeVariable;

class ResultProcessingStateFactory
{
    /** @var ResultProcessingItemSessionFactory */
    private $itemSessionFactory;

    /** @var StateVariableFactory */
    private $stateVariablesFactory;

    /** @var AssessmentResultComponentNavigator */
    private $resultComponentNavigator;

    public function __construct(
        AssessmentResultComponentNavigator $resultComponentNavigator,
        ResultProcessingItemSessionFactory $itemSessionFactory,
        StateVariableFactory $stateVariablesFactory
    ) {
        $this->resultComponentNavigator = $resultComponentNavigator;
        $this->itemSessionFactory = $itemSessionFactory;
        $this->stateVariablesFactory = $stateVariablesFactory;
    }

    /**
     * Creates an instance of State object.
     * This class will be used as a context for carrying assessment result variables during outcome processing.
     */
    public function createStateComponent(AssessmentTestInterface $test, AssessmentResult $result): ResultProcessingState
    {
        $state = new ResultProcessingState(
            $this->extractTestVariables($result),
            $test->getSections(),
            array_map(static function (AssessmentItemInterface $item): ExtendedAssessmentItemRef {
                return $item->getItemRef();
            }, $test->getItems())
        );

        foreach ($test->getItems() as $itemId => $item) {
            $itemResult = $this->resultComponentNavigator->findItemResultById($itemId, $result);

            if (null === $itemResult) {
                continue;
            }

            $itemSession = $this->itemSessionFactory->createItemSession($item->getItemRef(), $itemResult);
            $state->addAssessmentItemSession($itemId, $itemSession);
        }

        return $state;
    }

    /**
     * @return OutcomeVariable[]
     */
    private function extractTestVariables(AssessmentResult $result): array
    {
        return array_map(
            function (ResultOutcomeVariable $variable): OutcomeVariable {
                return $this->stateVariablesFactory->createFromResultOutcomeVariable($variable);
            },
            $this->resultComponentNavigator->findAllResultOutcomeVariables($result)
        );
    }
}
