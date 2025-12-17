<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult;

use App\Qti\AssessmentResult\AssessmentItemResponse;
use App\Qti\AssessmentResult\AssessmentResult;
use PHPUnit\Framework\TestCase;
use qtism\data\results\AssessmentResult as QtiAssessmentResult;

final class AssessmentResultTest extends TestCase
{
    public function testGetResponses(): void
    {
        $qtiAssessmentResultMock = $this->createMock(QtiAssessmentResult::class);
        $assessmentItemResponseMock = $this->createMock(AssessmentItemResponse::class);

        $assessmentResult = new AssessmentResult($qtiAssessmentResultMock, [$assessmentItemResponseMock]);

        self::assertCount(1, $assessmentResult->getResponses()->getItemResponses());
    }

    public function testGetResult(): void
    {
        $qtiAssessmentResultMock = $this->createMock(QtiAssessmentResult::class);
        $assessmentItemResponseMock = $this->createMock(AssessmentItemResponse::class);

        $assessmentResult = new AssessmentResult($qtiAssessmentResultMock, [$assessmentItemResponseMock]);

        self::assertSame($qtiAssessmentResultMock, $assessmentResult->getResult());
    }

    public function testHasItemResponseReturnFalse(): void
    {
        $qtiAssessmentResultMock = $this->createMock(QtiAssessmentResult::class);

        $assessmentItemResponseMock = $this->createMock(AssessmentItemResponse::class);
        $assessmentItemResponseMock->method('getIdentifier')->willReturn('ID');

        $assessmentResult = new AssessmentResult($qtiAssessmentResultMock, [$assessmentItemResponseMock]);

        self::assertFalse($assessmentResult->hasItemResponse('IDENTIFIER'));
    }

    public function testHasItemResponseReturnTrue(): void
    {
        $qtiAssessmentResultMock = $this->createMock(QtiAssessmentResult::class);

        $assessmentItemResponseMock = $this->createMock(AssessmentItemResponse::class);
        $assessmentItemResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $assessmentResult = new AssessmentResult($qtiAssessmentResultMock, [$assessmentItemResponseMock]);

        self::assertTrue($assessmentResult->hasItemResponse('IDENTIFIER'));
    }
}
