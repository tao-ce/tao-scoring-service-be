<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Collection;

use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentResult\Collection\AssessmentResponseCollection;
use PHPUnit\Framework\TestCase;

final class AssessmentResponseCollectionTest extends TestCase
{
    public function testGetResponses(): void
    {
        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);
        $assessmentResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $assessmentResponseCollection = new AssessmentResponseCollection($assessmentResponseMock);

        self::assertSame(['IDENTIFIER' => $assessmentResponseMock], $assessmentResponseCollection->getResponses());
    }

    public function testToArray(): void
    {
        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);
        $assessmentResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');
        $assessmentResponseMock->method('getResponse')->willReturn('RESPONSE');

        $assessmentResponseCollection = new AssessmentResponseCollection($assessmentResponseMock);

        self::assertSame(['IDENTIFIER' => 'RESPONSE'], $assessmentResponseCollection->toArray());
    }
}
