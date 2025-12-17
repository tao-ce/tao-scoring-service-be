<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult;

use App\Qti\AssessmentResult\AssessmentItemResponse;
use App\Qti\AssessmentResult\AssessmentResponse;
use PHPUnit\Framework\TestCase;

final class AssessmentItemResponseTest extends TestCase
{
    public function testGetIdentifier(): void
    {
        $assessmentItemResponse = new AssessmentItemResponse('ID', []);

        self::assertSame('ID', $assessmentItemResponse->getIdentifier());
    }

    public function testGetResponses(): void
    {
        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);
        $assessmentResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $assessmentItemResponse = new AssessmentItemResponse('IDENTIFER', [$assessmentResponseMock]);

        self::assertSame(
            ['IDENTIFIER' => $assessmentResponseMock],
            $assessmentItemResponse->getResponses()->getResponses()
        );
    }
}
