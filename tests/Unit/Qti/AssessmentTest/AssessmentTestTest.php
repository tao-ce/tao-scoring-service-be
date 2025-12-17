<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentTest;

use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTest;
use PHPUnit\Framework\TestCase;
use qtism\data\AssessmentTest as QtiAssessmentTest;

final class AssessmentTestTest extends TestCase
{
    public function testGetTestId(): void
    {
        $qtiTest = new QtiAssessmentTest('test-id', 'Test-title');

        self::assertEquals('test-id', (new AssessmentTest($qtiTest, []))->getId());
    }

    public function testGetItems(): void
    {
        $firstItemMock = $this->createMock(AssessmentItemInterface::class);
        $firstItemMock->method('getIdentifier')->willReturn('item-1');

        $secondItemMock = $this->createMock(AssessmentItemInterface::class);
        $secondItemMock->method('getIdentifier')->willReturn('item-2');

        $qtiTest = $this->createMock(QtiAssessmentTest::class);

        $items = (new AssessmentTest($qtiTest, [$firstItemMock, $secondItemMock]))->getItems();

        self::assertCount(2, $items);
        self::assertArrayHasKey('item-1', $items);
        self::assertInstanceOf(AssessmentItemInterface::class, $items['item-1']);
    }

    public function testGetExternallyScoredItems(): void
    {
        $firstItemMock = $this->createMock(AssessmentItemInterface::class);
        $firstItemMock->method('getIdentifier')->willReturn('item-1');
        $firstItemMock->method('isExternallyScored')->willReturn(false);

        $secondItemMock = $this->createMock(AssessmentItemInterface::class);
        $secondItemMock->method('getIdentifier')->willReturn('item-2');
        $secondItemMock->method('isExternallyScored')->willReturn(true);

        $qtiTest = $this->createMock(QtiAssessmentTest::class);

        $subject = new AssessmentTest($qtiTest, [$firstItemMock, $secondItemMock]);
        $items = $subject->getExternallyScoredItems();

        self::assertCount(1, $items);
        self::assertTrue($subject->hasExternallyScoredItem());
        self::assertArrayHasKey('item-2', $items);
        self::assertEquals(['item-2'], $subject->getExternallyScoredItemIdentifiers());
    }

    public function testGetHumanScoredItems(): void
    {
        $firstItemMock = $this->createMock(AssessmentItemInterface::class);
        $firstItemMock->method('getIdentifier')->willReturn('item-1');
        $firstItemMock->method('isHumanScored')->willReturn(false);

        $secondItemMock = $this->createMock(AssessmentItemInterface::class);
        $secondItemMock->method('getIdentifier')->willReturn('item-2');
        $secondItemMock->method('isHumanScored')->willReturn(true);

        $qtiTest = $this->createMock(QtiAssessmentTest::class);

        $subject = new AssessmentTest($qtiTest, [$firstItemMock, $secondItemMock]);
        $items = $subject->getHumanScoredItems();

        self::assertCount(1, $items);
        self::assertArrayHasKey('item-2', $items);
        self::assertTrue($subject->hasHumanScoredItem());
        self::assertEquals(['item-2'], $subject->getHumanScoredItemIdentifiers());
    }

    public function testAddItem(): void
    {
        $firstItemMock = $this->createMock(AssessmentItemInterface::class);
        $firstItemMock->method('getIdentifier')->willReturn('item-1');

        $qtiAssessmentTestMock = $this->createMock(QtiAssessmentTest::class);

        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemMock->method('getIdentifier')->willReturn('item-1');

        $assessmentTest = new AssessmentTest($qtiAssessmentTestMock, [$firstItemMock]);
        $assessmentTest->addItem($assessmentItemMock);

        self::assertCount(1, $assessmentTest->getItems());
    }
}
