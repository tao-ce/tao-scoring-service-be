<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Updater;

use App\Qti\AssessmentResult\Component\AssessmentResultComponentNavigator;
use App\Qti\AssessmentResult\Update\Factory\ResultOutcomeVariableUpdateFactory;
use App\Qti\AssessmentResult\Update\Model\OutcomeVariableUpdate;
use qtism\common\datatypes\QtiFloat;
use qtism\common\datatypes\QtiIdentifier;
use qtism\common\enums\Cardinality;
use qtism\data\results\ItemResult;
use qtism\data\results\ResultOutcomeVariable;
use qtism\data\state\Value;
use qtism\data\state\ValueCollection;

class AssessmentResultOutcomeVariableUpdater
{
    /** @var ResultOutcomeVariableUpdateFactory */
    private $variableUpdateFactory;

    /** @var AssessmentResultComponentNavigator */
    private $componentNavigator;

    public function __construct(
        ResultOutcomeVariableUpdateFactory $variableUpdateFactory,
        AssessmentResultComponentNavigator $componentNavigator
    ) {
        $this->variableUpdateFactory = $variableUpdateFactory;
        $this->componentNavigator = $componentNavigator;
    }

    public function replaceVariableValue(
        string $variableId,
        float $score,
        ItemResult $itemResult
    ): OutcomeVariableUpdate {
        $variable = $this->componentNavigator
            ->findResultOutcomeVariableById($variableId, $itemResult);

        if (null === $variable) {
            $variable = $this->createVariable($variableId, $itemResult);
        }

        $this->setVariableValue($variable, $score);

        return $this->variableUpdateFactory->createFloatOutcomeVariable((string)$score, $variableId);
    }

    public function addValueToVariable(
        string $variableId,
        float $score,
        ItemResult $itemResult
    ): OutcomeVariableUpdate {
        $variable = $this->componentNavigator
            ->findResultOutcomeVariableById($variableId, $itemResult);

        if (null === $variable) {
            $variable = $this->createVariable($variableId, $itemResult);
        }

        $updatedValue = (float)$this->componentNavigator->getOutcomeVariableStringValue($variable) + $score;
        $this->setVariableValue($variable, $updatedValue);

        return $this->variableUpdateFactory->createFloatOutcomeVariable((string)$updatedValue, $variableId);
    }

    private function setVariableValue(ResultOutcomeVariable $variable, float $value): void
    {
        $values = new ValueCollection();
        $values->attach(new Value(new QtiFloat($value)));
        $variable->setValues($values);
    }

    private function createVariable(string $variableId, ItemResult $itemResult): ResultOutcomeVariable
    {
        $variable = new ResultOutcomeVariable(new QtiIdentifier($variableId), Cardinality::SINGLE);
        $itemResult->getItemVariables()->attach($variable);

        return $variable;
    }
}
