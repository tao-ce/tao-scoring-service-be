<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Collection;

use App\Qti\AssessmentResult\AssessmentItemResponse;
use App\Qti\AssessmentResult\Collection\AssessmentItemResponseCollection;
use PHPUnit\Framework\TestCase;

final class AssessmentItemResponseCollectionTest extends TestCase
{
    public function testGetByIdentifier(): void
    {
        $assessmentItemResponseMock = $this->createMock(AssessmentItemResponse::class);
        $assessmentItemResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $assessmentItemResponseCollection = new AssessmentItemResponseCollection($assessmentItemResponseMock);

        self::assertSame(
            $assessmentItemResponseMock,
            $assessmentItemResponseCollection->getByIdentifier('IDENTIFIER')
        );
    }

    public function testGetItemResponses(): void
    {
        $assessmentItemResponseMock = $this->createMock(AssessmentItemResponse::class);
        $assessmentItemResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $assessmentItemResponseCollection = new AssessmentItemResponseCollection($assessmentItemResponseMock);

        self::assertSame(
            ['IDENTIFIER' => $assessmentItemResponseMock],
            $assessmentItemResponseCollection->getItemResponses()
        );
    }

    public function testHasItemResponseReturnFalse(): void
    {
        $assessmentItemResponseMock = $this->createMock(AssessmentItemResponse::class);
        $assessmentItemResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $assessmentItemResponseCollection = new AssessmentItemResponseCollection($assessmentItemResponseMock);

        self::assertFalse($assessmentItemResponseCollection->hasItemResponse('ID'));
    }

    public function testHasItemResponseReturnTrue(): void
    {
        $assessmentItemResponseMock = $this->createMock(AssessmentItemResponse::class);
        $assessmentItemResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $assessmentItemResponseCollection = new AssessmentItemResponseCollection($assessmentItemResponseMock);

        self::assertTrue($assessmentItemResponseCollection->hasItemResponse('IDENTIFIER'));
    }
}
