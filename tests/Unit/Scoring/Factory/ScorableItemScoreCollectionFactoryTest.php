<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Factory;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Scoring\Factory\ScorableItemScoreCollectionFactory;
use PHPUnit\Framework\TestCase;

class ScorableItemScoreCollectionFactoryTest extends TestCase
{
    private const SCORABLE_ITEM_ID = 'scorable_item_id';
    private const OUTCOME_DECLARATIONS = ['OUTCOME_VAR' => 123];
    private ScorableItemScoreCollectionFactory $subject;

    protected function setUp(): void
    {
        $this->subject = new ScorableItemScoreCollectionFactory();
    }

    public function testItCreatesCollection(): void
    {
        $scorableItemMock = $this->createMock(ScorableItem::class);
        $scorableItemMock
            ->expects($this->once())
            ->method('getQtiIdentifier')
            ->willReturn(self::SCORABLE_ITEM_ID);

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock
            ->expects($this->once())
            ->method('getScorableItemById')
            ->with(self::SCORABLE_ITEM_ID)
            ->willReturn($scorableItemMock);

        $collection = $this->subject->create(
            self::SCORABLE_ITEM_ID,
            self::OUTCOME_DECLARATIONS,
            $deliveryExecutionMock,
            false,
            false,
            false,
            null,
            false
        );

        self::assertSame(self::SCORABLE_ITEM_ID, $collection->getScorableItem()->getQtiIdentifier());
        self::assertSame(self::OUTCOME_DECLARATIONS, $collection->getOutcomeDeclarations());
        self::assertSame(false, $collection->hasNotEnoughBasisForAssessment());
        self::assertSame(false, $collection->isSuspicious());
        self::assertSame(false, $collection->isAppeal());
    }
}
