<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Registry;

use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Collection\AssessmentTestCollection;
use App\Scoring\Engine\HblScoringEngine;
use App\Scoring\Engine\ScoringEngineInterface;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Registry\ScoringEngineRegistry;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ScoringEngineRegistryTest extends TestCase
{
    private ScoringEngineInterface|MockObject $scoringEngineMock;
    private AssessmentItemInterface|MockObject $itemMock;
    private AssessmentTestInterface|MockObject $testMock;
    private ScoringEngineRegistry $subject;

    protected function setUp(): void
    {
        $this->scoringEngineMock = $this->createMock(ScoringEngineInterface::class);
        $this->scoringEngineMock
            ->method('getName')
            ->willReturn('manual');

        $this->itemMock = $this->createMock(AssessmentItemInterface::class);
        $this->testMock = $this->createMock(AssessmentTestInterface::class);
        $this->testMock
            ->method('getItems')
            ->willReturn([$this->itemMock]);

        $this->subject = new ScoringEngineRegistry([$this->scoringEngineMock]);
    }

    public function testGetAvailableEngines(): void
    {
        $engines = $this->subject->getAvailableScoringEngines();

        self::assertCount(1, $engines);
        self::assertSame($this->scoringEngineMock, $engines['manual']);
    }

    public function testGetHblScoringEngineReturnNull(): void
    {
        self::assertNull($this->subject->getHblScoringEngine());
    }

    public function testGetHblScoringEngine(): void
    {
        $scoringEngineRegistry = new ScoringEngineRegistry([$this->createMock(HblScoringEngine::class)]);

        self::assertNotNull($scoringEngineRegistry->getHblScoringEngine());
    }

    public function testHasScoringEngineForNameReturnFalse(): void
    {
        self::assertFalse($this->subject->hasScoringEngineForName('engine'));
    }

    public function testHasScoringEngineForNameReturnTrue(): void
    {
        self::assertTrue($this->subject->hasScoringEngineForName('manual'));
    }

    public function testHasScoringEngineForTest(): void
    {
        $eligibleItemStub = $this->createStub(AssessmentItemInterface::class);
        $testMock = $this->createMock(AssessmentTestInterface::class);
        $testMock
            ->method('getItems')
            ->willReturn([$eligibleItemStub]);

        $this->scoringEngineMock->expects(self::exactly(2))
            ->method('supports')
            ->with($eligibleItemStub)
            ->willReturnOnConsecutiveCalls(
                true,
                false
            );

        self::assertNotEmpty($this->subject->getEligibleEngines($testMock));
        self::assertEmpty($this->subject->getEligibleEngines($testMock));
    }

    public function testGetScoringEngineForItem(): void
    {
        $this->scoringEngineMock
            ->expects(self::once())
            ->method('supports')
            ->with($this->itemMock)
            ->willReturn(true);

        $this->assertSame(
            $this->scoringEngineMock,
            $this->subject->getScoringEngineForItem($this->itemMock)
        );
    }

    public function testGetEligibleEnginesForOneTest(): void
    {
        $testCollection = $this->createMock(AssessmentTestCollection::class);
        $testCollection
            ->expects(self::once())
            ->method('getTests')
            ->willReturn([$this->testMock]);

        $this->scoringEngineMock
            ->expects(self::once())
            ->method('supports')
            ->with($this->itemMock)
            ->willReturn(true);

        $this->assertSame(
            [$this->scoringEngineMock->getName()],
            $this->subject->getEligibleEnginesForTests($testCollection)
        );
    }
    public function testGetEligibleEnginesForMultipleTests(): void
    {
        $testCollection = $this->createMock(AssessmentTestCollection::class);
        $testCollection
            ->expects(self::once())
            ->method('getTests')
            ->willReturn([$this->testMock, $this->testMock, $this->testMock]);

        $this->scoringEngineMock
            ->expects(self::exactly(3))
            ->method('supports')
            ->with($this->itemMock)
            ->willReturn(true);

        $this->assertSame(
            [$this->scoringEngineMock->getName()],
            $this->subject->getEligibleEnginesForTests($testCollection)
        );
    }

    public function testGetScoringEngineForItemWhenNotSupported(): void
    {
        $this->scoringEngineMock
            ->expects(self::once())
            ->method('supports')
            ->with($this->itemMock)
            ->willReturn(false);

        $this->itemMock
            ->expects(self::once())
            ->method('getIdentifier')
            ->willReturn('foo');

        $this->expectException(UnprocessableItemException::class);
        $this->expectExceptionMessage('The following item cannot be processed by any Scoring Engine: foo');

        $this->subject->getScoringEngineForItem($this->itemMock);
    }

    public function testFlushDeliveries(): void
    {
        $this->scoringEngineMock
            ->expects(self::once())
            ->method('flushDeliveries');

        $this->subject->flushDeliveries();
    }

    public function testFlushResponses(): void
    {
        $this->scoringEngineMock
            ->expects(self::once())
            ->method('flushResponses');

        $this->subject->flushResponses();
    }
}
