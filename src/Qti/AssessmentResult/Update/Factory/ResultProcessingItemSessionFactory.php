<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Factory;

use App\Qti\AssessmentResult\Component\AssessmentResultComponentNavigator;
use qtism\data\ExtendedAssessmentItemRef;
use qtism\data\results\ItemResult;
use qtism\runtime\tests\AssessmentItemSession;

class ResultProcessingItemSessionFactory
{
    /** @var AssessmentResultComponentNavigator */
    private $resultComponentNavigator;

    /** @var StateVariableFactory */
    private $stateVariablesFactory;

    public function __construct(
        AssessmentResultComponentNavigator $resultComponentNavigator,
        StateVariableFactory $stateVariablesFactory
    ) {
        $this->resultComponentNavigator = $resultComponentNavigator;
        $this->stateVariablesFactory = $stateVariablesFactory;
    }

    /**
     * Each item session will carry variables of particular item (taken from assessment result XML)
     * during outcome processing
     */
    public function createItemSession(ExtendedAssessmentItemRef $itemRef, ItemResult $itemResult): AssessmentItemSession
    {
        $itemSession = new AssessmentItemSession(clone $itemRef);

        foreach ($this->resultComponentNavigator->findAllItemResultOutcomeVariables($itemResult) as $variable) {
            $itemSession->setVariable($this->stateVariablesFactory->createFromResultOutcomeVariable($variable));
        }

        return $itemSession;
    }
}
