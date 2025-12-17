<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Factory;

use App\Qti\AssessmentResult\AssessmentItemResponse;
use App\Qti\AssessmentResult\AssessmentResult;
use App\Qti\AssessmentResult\AssessmentResultInterface;
use qtism\data\results\AssessmentResult as QtiAssessmentResult;

class AssessmentResultFactory implements AssessmentResultFactoryInterface
{
    private AssessmentResultComponentFactoryInterface $assessmentResultComponentFactory;
    private AssessmentItemResponseFactory $assessmentItemResponseFactory;

    public function __construct(
        AssessmentResultComponentFactoryInterface $assessmentResultComponentFactory,
        AssessmentItemResponseFactory $assessmentItemResponseFactory
    ) {
        $this->assessmentResultComponentFactory = $assessmentResultComponentFactory;
        $this->assessmentItemResponseFactory = $assessmentItemResponseFactory;
    }

    public function createFromXmlString(string $xmlString): AssessmentResultInterface
    {
        $qtiAssessmentResult = $this->assessmentResultComponentFactory->createFromXmlString($xmlString);

        return new AssessmentResult(
            $qtiAssessmentResult,
            $this->createItemResponses($qtiAssessmentResult)
        );
    }

    /**
     * @return AssessmentItemResponse[]
     */
    private function createItemResponses(QtiAssessmentResult $qtiAssessmentResult): array
    {
        $itemResponses = [];
        foreach ($qtiAssessmentResult->getItemResults() as $itemResult) {
            $itemResponses[] = $this->assessmentItemResponseFactory->createFromItemResult($itemResult);
        }

        return $itemResponses;
    }
}
