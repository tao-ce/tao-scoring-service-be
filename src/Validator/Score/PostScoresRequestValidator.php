<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\Score;

use App\Validator\AbstractRequestValidator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Type;

class PostScoresRequestValidator extends AbstractRequestValidator
{
    private const PARAM_SCORES = 'scores';
    private const PARAM_SCORE_ITEM_ID = 'itemId';
    private const PARAM_SCORE_DELIVERY_ID = 'deliveryId';
    private const PARAM_SCORE_DELIVERY_EXECUTION_ID = 'deliveryExecutionId';
    private const PARAM_SCORE_OUTCOME_DECLARATIONS = 'outcomeDeclarations';
    private const PARAM_SCORE_OUTCOME_DECLARATION_ID = 'outcomeDeclarationId';
    private const PARAM_SCORE_OUTCOME_DECLARATION_SCORE = 'score';
    private const PARAM_SCORE_FORCED = 'forced';

    public function getScores(Request $request): array
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_SCORES);
    }

    protected function getRequestData(Request $request): array
    {
        return $this->extractRequestJsonContent($request);
    }

    /** @inheritDoc */
    protected function getRequestValidationConstraint()
    {
        return new Collection([
            self::PARAM_SCORES => new All([
                new Collection([
                    self::PARAM_SCORE_ITEM_ID => [
                        new NotBlank(),
                        new Type(['string']),
                    ],
                    self::PARAM_SCORE_DELIVERY_ID => [
                        new NotBlank(),
                        new Type(['string']),
                    ],
                    self::PARAM_SCORE_DELIVERY_EXECUTION_ID => [
                        new NotBlank(),
                        new Type(['string']),
                    ],
                    self::PARAM_SCORE_OUTCOME_DECLARATIONS => [
                        new NotBlank(),
                        new All([
                            new Collection([
                                self::PARAM_SCORE_OUTCOME_DECLARATION_ID => [
                                    new NotBlank(),
                                    new Type(['string']),
                                ],
                                self::PARAM_SCORE_OUTCOME_DECLARATION_SCORE => [
                                    new NotBlank(),
                                    new Type(['integer']),
                                ],
                            ]),
                        ]),
                    ],
                    self::PARAM_SCORE_FORCED => [
                        new Type('boolean'),
                    ],
                ]),
            ]),
        ]);
    }
}
