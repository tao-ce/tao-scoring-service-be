<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Factory;

use App\Qti\AssessmentResult\Update\Model\OutcomeVariableUpdate;
use qtism\common\enums\BaseType;
use qtism\common\enums\Cardinality;
use qtism\runtime\common\OutcomeVariable;

class ResultOutcomeVariableUpdateFactory
{
    private $cardinalityMap = [
        Cardinality::SINGLE => OutcomeVariableUpdate::CARDINALITY_SINGLE,
        Cardinality::MULTIPLE => OutcomeVariableUpdate::CARDINALITY_MULTIPLE,
        Cardinality::ORDERED => OutcomeVariableUpdate::CARDINALITY_ORDERED,
        Cardinality::RECORD => OutcomeVariableUpdate::CARDINALITY_RECORD,
    ];

    public function createFromOutcomeVariable(OutcomeVariable $variable): OutcomeVariableUpdate
    {
        $value = (string)$variable->getValue();
        $identifier = $variable->getIdentifier();
        $cardinality = $this->cardinalityMap[$variable->getCardinality()] ?? OutcomeVariableUpdate::CARDINALITY_SINGLE;

        switch ($variable->getBaseType()) {
            case BaseType::IDENTIFIER:
                return $this->createIdentifierOutcomeVariable($value, $identifier, $cardinality);
            case BaseType::BOOLEAN:
                return $this->createBooleanOutcomeVariable($value, $identifier, $cardinality);
            case BaseType::FLOAT:
                return $this->createFloatOutcomeVariable($value, $identifier, $cardinality);
            default:
                return $this->createStringOutcomeVariable($value, $identifier, $cardinality);
        }
    }

    public function createBooleanOutcomeVariable(
        string $value,
        string $identifier,
        string $cardinality = OutcomeVariableUpdate::CARDINALITY_SINGLE
    ): OutcomeVariableUpdate {
        return new OutcomeVariableUpdate($value, $identifier, OutcomeVariableUpdate::TYPE_BOOLEAN, $cardinality);
    }

    public function createFloatOutcomeVariable(
        string $value,
        string $identifier,
        string $cardinality = OutcomeVariableUpdate::CARDINALITY_SINGLE
    ): OutcomeVariableUpdate {
        return new OutcomeVariableUpdate($value, $identifier, OutcomeVariableUpdate::TYPE_FLOAT, $cardinality);
    }

    public function createIdentifierOutcomeVariable(
        string $value,
        string $identifier,
        string $cardinality = OutcomeVariableUpdate::CARDINALITY_SINGLE
    ): OutcomeVariableUpdate {
        return new OutcomeVariableUpdate($value, $identifier, OutcomeVariableUpdate::TYPE_IDENTIFIER, $cardinality);
    }

    public function createStringOutcomeVariable(
        string $value,
        string $identifier,
        string $cardinality = OutcomeVariableUpdate::CARDINALITY_SINGLE
    ): OutcomeVariableUpdate {
        return new OutcomeVariableUpdate($value, $identifier, OutcomeVariableUpdate::TYPE_STRING, $cardinality);
    }
}
