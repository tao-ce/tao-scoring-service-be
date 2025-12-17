<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult;

use App\Qti\AssessmentResult\Collection\AssessmentItemResponseCollection;
use qtism\data\results\AssessmentResult as QtiAssessmentResult;

final class AssessmentResult implements AssessmentResultInterface
{
    private AssessmentItemResponseCollection $itemResponses;
    private QtiAssessmentResult $result;

    /**
     * @param AssessmentItemResponse[] $itemResponses
     */
    public function __construct(QtiAssessmentResult $result, array $itemResponses)
    {
        $this->result = $result;
        $this->itemResponses = new AssessmentItemResponseCollection(...$itemResponses);
    }

    public function getResponses(): AssessmentItemResponseCollection
    {
        return $this->itemResponses;
    }

    public function getResult(): QtiAssessmentResult
    {
        return $this->result;
    }

    public function hasItemResponse(string $identifier): bool
    {
        return $this->itemResponses->hasItemResponse($identifier);
    }
}
