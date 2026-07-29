<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Evaluator;

use App\Scoring\Evaluator\Interface\EvaluableInterface;
use App\Scoring\Evaluator\Interface\NotEnoughBasisEvaluableInterface;
use App\Scoring\Exception\EvaluatorException;
use App\Scoring\Exception\NotEnoughBasisForAssessmentException;

class NotEnoughBasisForAssessmentEvaluator extends AbstractEvaluator
{
    private const NAME = 'notEnoughBasisForAssessmentEvaluator';
    protected function getEvaluatorName(): string
    {
        return self::NAME;
    }

    /**
     * @throws NotEnoughBasisForAssessmentException
     * @throws EvaluatorException
     */
    public function evaluateElements(EvaluableInterface $compare, EvaluableInterface $compareTo): bool
    {
        if (
            !$compare instanceof NotEnoughBasisEvaluableInterface ||
            !$compareTo instanceof NotEnoughBasisEvaluableInterface
        ) {
            throw EvaluatorException::fromInvalidEvaluableInterface(
                $this->getEvaluatorName(),
                NotEnoughBasisEvaluableInterface::class
            );
        }

        if ($compare->getIsNotEnoughBasisForAssessment() && $compareTo->getIsNotEnoughBasisForAssessment()) {
            throw NotEnoughBasisForAssessmentException::fromIsNotEnoughBasisForAssessment();
        }

        return false;
    }
}
