<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Factory;

use App\Qti\AssessmentResult\AssessmentItemResponse;
use App\Qti\AssessmentResult\AssessmentResponse;
use qtism\data\results\ItemResult;

class AssessmentItemResponseFactory
{
    private AssessmentResponseFactory $assessmentResponseFactory;

    public function __construct(AssessmentResponseFactory $assessmentResponseFactory)
    {
        $this->assessmentResponseFactory = $assessmentResponseFactory;
    }

    /**
     * @param AssessmentResponse[] $responses
     */
    public function createFrom(string $identifier, array $responses): AssessmentItemResponse
    {
        return new AssessmentItemResponse($identifier, $responses);
    }

    public function createFromItemResult(ItemResult $itemResult): AssessmentItemResponse
    {
        return $this->createFrom(
            $itemResult->getIdentifier()->getValue(),
            $this->assessmentResponseFactory->createFromItemResult($itemResult)
        );
    }
}
