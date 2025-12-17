<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Factory;

use Psr\Log\LoggerInterface;
use qtism\data\results\ResultOutcomeVariable;
use qtism\runtime\common\OutcomeVariable;
use Throwable;

class StateVariableFactory
{
    /** @var StateVariableValueFactory */
    private $variableValueFactory;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        StateVariableValueFactory $variableValueFactory,
        LoggerInterface $logger
    ) {
        $this->variableValueFactory = $variableValueFactory;
        $this->logger = $logger;
    }

    public function createFromResultOutcomeVariable(ResultOutcomeVariable $resultVariable): OutcomeVariable
    {
        $stateVariable = new OutcomeVariable(
            $resultVariable->getIdentifier()->getValue(),
            $resultVariable->getCardinality(),
            $resultVariable->getBaseType()
        );

        $this->copyVariableValue($stateVariable, $resultVariable);

        return $stateVariable;
    }

    private function copyVariableValue(OutcomeVariable $stateVariable, ResultOutcomeVariable $resultVariable): void
    {
        $values = $resultVariable->getValues();

        if (null === $values) {
            return;
        }

        try {
            $value = $this->variableValueFactory->createQtiValue($resultVariable->getBaseType(), $values[0]);
            $stateVariable->setValue($value);
        } catch (Throwable $exception) {
            $this->logger->warning(
                sprintf(
                    'Unable to copy value of result variable "%s" into state variable: %s',
                    $resultVariable->getIdentifier()->getValue(),
                    $exception->getMessage()
                )
            );
        }
    }
}
