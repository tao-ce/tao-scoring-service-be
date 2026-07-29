<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Evaluator;

use App\Scoring\Evaluator\Interface\EvaluableInterface;
use App\Scoring\Evaluator\Interface\GradeAchievedEvaluableInterface;
use App\Scoring\Exception\EvaluatorException;

class GradeAchievedEvaluator extends AbstractEvaluator
{
    private const NAME = 'gradeAchievedEvaluator';
    protected function getEvaluatorName(): string
    {
        return self::NAME;
    }

    /**
     * @throws EvaluatorException
     */
    public function evaluateElements(EvaluableInterface $compare, EvaluableInterface $compareTo): bool
    {
        if (
            !$compare instanceof GradeAchievedEvaluableInterface ||
            !$compareTo instanceof GradeAchievedEvaluableInterface
        ) {
            throw EvaluatorException::fromInvalidEvaluableInterface(
                $this->getEvaluatorName(),
                GradeAchievedEvaluableInterface::class
            );
        }

        return null !== $compare->getGradeAchieved() && $compare->getGradeAchieved() === $compareTo->getGradeAchieved();
    }
}
