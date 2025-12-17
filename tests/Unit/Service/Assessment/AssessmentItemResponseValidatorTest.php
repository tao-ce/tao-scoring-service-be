<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Assessment;

use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Scoring\Collection\ScoringEnginesCollection;
use App\Scoring\Engine\ScoringEngineInterface;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Service\Assessment\AssessmentItemResponseValidator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class AssessmentItemResponseValidatorTest extends TestCase
{
    /** @var MockObject|ScoringEngineRegistry */
    private MockObject $scoringEngineRegistryMock;

    private AssessmentItemResponseValidator $assessmentItemResponseValidator;

    protected function setUp(): void
    {
        $this->scoringEngineRegistryMock = $this->createMock(ScoringEngineRegistry::class);
        $this->assessmentItemResponseValidator = new AssessmentItemResponseValidator($this->scoringEngineRegistryMock);
    }

    public function testValidateReturnFalseWithoutEngine(): void
    {
        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);

        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getScoringEnginesForItem')
            ->with($assessmentItemMock)
            ->willThrowException(new UnprocessableItemException());

        self::assertFalse(
            $this->assessmentItemResponseValidator->validate($assessmentItemMock, $assessmentResponseMock)
        );
    }

    public function testValidateReturnTrue(): void
    {
        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);

        $scoringEngineMock = $this->createMock(ScoringEngineInterface::class);
        $scoringEngineMock
            ->expects(self::once())
            ->method('validateResponse')
            ->with($assessmentItemMock, $assessmentResponseMock)
            ->willReturn(true);
    
        $scoringEnginesCollectionMock = $this->createMock(ScoringEnginesCollection::class);
        $scoringEnginesCollectionMock->method('getAll')->willReturn([$scoringEngineMock]);
        
        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getScoringEnginesForItem')
            ->with($assessmentItemMock)
            ->willReturn($scoringEnginesCollectionMock);

        self::assertTrue(
            $this->assessmentItemResponseValidator->validate($assessmentItemMock, $assessmentResponseMock)
        );
    }
}
