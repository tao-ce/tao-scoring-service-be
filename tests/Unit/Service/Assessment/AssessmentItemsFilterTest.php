<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Assessment;

use App\Qti\AssessmentResult\AssessmentResultInterface;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Service\Assessment\AssessmentItemsFilter;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class AssessmentItemsFilterTest extends TestCase
{
    /** @var ScoringEngineRegistry|MockObject */
    private MockObject $scoringEngineRegistryMock;

    private AssessmentItemsFilter $assessmentItemsFilter;

    protected function setUp(): void
    {
        $this->scoringEngineRegistryMock = $this->createMock(ScoringEngineRegistry::class);
        $this->assessmentItemsFilter = new AssessmentItemsFilter($this->scoringEngineRegistryMock);
    }

    public function testFilterFromTestReturnZero(): void
    {
        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);

        $assessmentTestMock = $this->createMock(AssessmentTestInterface::class);
        $assessmentTestMock
            ->expects(self::once())
            ->method('getItems')
            ->willReturn([$assessmentItemMock]);

        $assessmentResultMock = $this->createMock(AssessmentResultInterface::class);
        $assessmentResultMock->method('hasItemResponse')->willReturn(false);

        $this->scoringEngineRegistryMock
            ->method('getScoringEngineForItem')
            ->willThrowException(new UnprocessableItemException());

        self::assertCount(
            0,
            $this->assessmentItemsFilter->filterFromTest($assessmentTestMock, $assessmentResultMock)
        );
    }

    public function testFilterFromTest(): void
    {
        $assessmentItemFirstMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemFirstMock->method('getIdentifier')->willReturn('FIRST');

        $assessmentItemSecondMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemSecondMock->method('getIdentifier')->willReturn('SECOND');

        $assessmentItemThirdMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemThirdMock->method('getIdentifier')->willReturn('THIRD');

        $assessmentTestMock = $this->createMock(AssessmentTestInterface::class);
        $assessmentTestMock
            ->method('getItems')
            ->willReturn([$assessmentItemFirstMock, $assessmentItemSecondMock, $assessmentItemThirdMock]);

        $assessmentResultMock = $this->createMock(AssessmentResultInterface::class);
        $assessmentResultMock
            ->expects(self::exactly(3))
            ->method('hasItemResponse')
            ->withConsecutive(
                ['FIRST'], ['SECOND'], ['THIRD']
            )
            ->willReturnOnConsecutiveCalls(
                false, true, true
            );

        self::assertCount(
            2,
            $this->assessmentItemsFilter->filterFromTest($assessmentTestMock, $assessmentResultMock)
        );
    }
}
