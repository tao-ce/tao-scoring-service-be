<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Exception;

use Exception;

class ScoringStrategyRunException extends Exception
{
    public static function fromNotEnoughScoresToEvaluate(string $taoDeliveryExecutionId, string $scoringStrategyName): self
    {
        return new self(
            sprintf(
                'Not enough scores to evaluate scoring strategy %s for DeliveryExecution: `%s`',
                $taoDeliveryExecutionId,
                $scoringStrategyName
            )
        );
    }

    public static function fromToManyScoresToEvaluate(string $taoDeliveryExecutionId, string $scoringStrategyName): self
    {
        return new self(
            sprintf(
                'To many scores to evaluate scoring strategy %s for DeliveryExecution: `%s`',
                $taoDeliveryExecutionId,
                $scoringStrategyName
            )
        );
    }

    public static function fromScoresEvaluationFailed(): self
    {
        return new self('Scoring strategy run failed, terminating DeliveryExecution Scoring');
    }

    public static function fromNotEnoughBasisForAssessment(NotEnoughBasisForAssessmentException $e): self
    {
        return new self($e->getMessage());
    }
}
