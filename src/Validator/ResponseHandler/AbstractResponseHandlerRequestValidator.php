<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\ResponseHandler;

use App\Validator\AbstractRequestValidator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

abstract class AbstractResponseHandlerRequestValidator extends AbstractRequestValidator
{
    private const PARAM_ENGINE = 'engine';
    private const PARAM_SCHEDULE = 'schedule';

    protected function getRequestData(Request $request): array
    {
        return $this->extractRequestJsonContent($request);
    }

    protected function getProcessingRulesValidationConstraint(): array
    {
        return [
            new NotBlank(),
            new Type(['array']),
            new All([
                new Collection([
                    self::PARAM_ENGINE => [
                        new NotBlank(),
                        new Type(['string'])
                    ],
                    self::PARAM_SCHEDULE => [
                        new NotBlank(['allowNull' => true]),
                        new Type(['string'])
                    ]
                ]),
            ]),
            new Callback([
                'callback' => static function ($rules, ExecutionContextInterface $context): void {
                    if (!is_array($rules)) {
                        return;
                    }

                    $uniqueRules = [];

                    foreach ($rules as $rule) {
                        if (empty($rule[self::PARAM_ENGINE])) {
                            continue;
                        }

                        $uniqueRules[$rule[self::PARAM_ENGINE]] = $rule;
                    }

                    if (count($uniqueRules) !== count($rules)) {
                        $context->buildViolation('Engine configuration duplicate')
                            ->addViolation();
                    }
                }
            ])
        ];
    }
}
