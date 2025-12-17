<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Domain\Entity\ScorableItem;
use App\Factory\ScorableItemFactory;
use App\Qti\AssessmentResult\AssessmentItemResponse;
use App\Qti\AssessmentResult\Collection\AssessmentResponseCollection;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class ScorableItemFactoryTest extends TestCase
{

    private MockObject|AssessmentItemInterface $assessmentItemMock;
    private ScorableItemFactory $scorableItemFactory;

    protected function setUp(): void
    {
        $this->scorableItemFactory = new ScorableItemFactory();
        $this->assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $this->assessmentItemMock
            ->expects(self::once())
            ->method('getIdentifier')
            ->willReturn('IDENTIFIER');
    }

    public function testCreateFromItemWithoutResponse(): void
    {
        $this->assessmentItemMock
            ->expects(self::once())
            ->method('getItemResponse')
            ->willReturn(null);

        $scorableItem = $this->scorableItemFactory->createFromItem($this->assessmentItemMock);

        $this->assertNull($scorableItem->getResponse());
    }

    public function testCreateFromItem(): void
    {
        $assessmentResponseCollectionMock = $this->createMock(AssessmentResponseCollection::class);
        $assessmentResponseCollectionMock
            ->expects(self::once())
            ->method('toArray')
            ->willReturn(['response']);

        $assessmentItemResponseMock = $this->createMock(AssessmentItemResponse::class);
        $assessmentItemResponseMock
            ->expects(self::once())
            ->method('getResponses')
            ->willReturn($assessmentResponseCollectionMock);

        $this->assessmentItemMock
            ->expects(self::once())
            ->method('getItemResponse')
            ->willReturn($assessmentItemResponseMock);

        $scorableItem = $this->scorableItemFactory->createFromItem($this->assessmentItemMock);

        $this->assertSame('IDENTIFIER', $scorableItem->getQtiIdentifier());
        $this->assertSame(['response'], $scorableItem->getResponse());
        $this->assertSame(ScorableItem::STATUS_PENDING, $scorableItem->getStatus());
    }
}
