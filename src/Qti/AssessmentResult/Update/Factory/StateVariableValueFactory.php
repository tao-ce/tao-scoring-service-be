<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Factory;

use qtism\common\datatypes\QtiBoolean;
use qtism\common\datatypes\QtiDatatype;
use qtism\common\datatypes\QtiDuration;
use qtism\common\datatypes\QtiFloat;
use qtism\common\datatypes\QtiIdentifier;
use qtism\common\datatypes\QtiInteger;
use qtism\common\datatypes\QtiString;
use qtism\common\enums\BaseType;
use qtism\data\state\Value;

class StateVariableValueFactory
{
    /**
     * Creates an instance of required QtiDatatype value depending on specified base type and value
     */
    public function createQtiValue(int $baseType, $value): QtiDatatype
    {
        if ($value instanceof Value) {
            $value = $value->getValue();
        }

        if ($value instanceof QtiDatatype) {
            return $value;
        }

        switch ($baseType) {
            case BaseType::IDENTIFIER:
                return new QtiIdentifier((string)$value);
            case BaseType::BOOLEAN:
                return new QtiBoolean((bool)$value);
            case BaseType::INTEGER:
                return new QtiInteger((int)$value);
            case BaseType::FLOAT:
                return new QtiFloat((float)$value);
            case BaseType::DURATION:
                return new QtiDuration((string)$value);
            default:
                return new QtiString((string)$value);
        }
    }
}
