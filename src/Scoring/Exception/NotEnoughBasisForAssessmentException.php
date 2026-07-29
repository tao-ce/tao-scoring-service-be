<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Exception;

use App\Scoring\Exception\Interface\EvaluatorExceptionInterface;
use Exception;

class NotEnoughBasisForAssessmentException extends Exception implements EvaluatorExceptionInterface
{
    public static function fromIsNotEnoughBasisForAssessment(): self
    {
        return new self('Scoring strategy run failed, DeliveryExecution has NotEnoughBasisForAssessment');
    }
}
