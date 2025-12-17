<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ResponseHandler;

use App\Service\ResponseHandler\Exception\ResponseHandlerValidatorException;
use App\Service\ResponseHandler\Validator\ProcessingRuleValidatorInterface;

class ResponseHandlerProcessingRulesValidator
{
    /** @var ProcessingRuleValidatorInterface[] */
    private array $processingRuleValidators;

    public function __construct(iterable $processingRuleValidators = [])
    {
        foreach ($processingRuleValidators as $processingRuleValidator) {
            $this->processingRuleValidators[] = $processingRuleValidator;
        }
    }

    /**
     * @throws ResponseHandlerValidatorException
     */
    public function validate(array $processingRules): void
    {
        foreach ($processingRules as $processingRule) {
            $this->validateRule($processingRule);
        }
    }

    /**
     * @throws ResponseHandlerValidatorException
     */
    private function validateRule(array $processingRule): void
    {
        foreach ($this->processingRuleValidators as $processingRuleValidator) {
            if ($processingRuleValidator->apply($processingRule)) {
                $processingRuleValidator->validate($processingRule);
            }
        }
    }
}
