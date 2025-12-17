<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Model;

use App\Domain\Entity\ScorableItem;
use App\Scoring\Model\ScorableItemScoreCollection;
use PHPUnit\Framework\TestCase;

class ScorableItemScoreCollectionTest extends TestCase
{
    private const SCORABLE_ITEM_ID = 'scorable_item_id';
    private const OUTCOME_DECLARATIONS = [];
    private ScorableItem $scorableItemMock;
    private ScorableItemScoreCollection $subject;

    protected function setUp(): void
    {
        $this->scorableItemMock = $this->createMock(ScorableItem::class);
        $this->subject = new ScorableItemScoreCollection(
            $this->scorableItemMock,
            self::OUTCOME_DECLARATIONS
        );
    }

    public function testGetters(): void
    {
        $this->scorableItemMock
            ->expects($this->once())
            ->method('getQtiIdentifier')
            ->willReturn(self::SCORABLE_ITEM_ID);

        self::assertSame(self::SCORABLE_ITEM_ID, $this->subject->getScorableItem()->getQtiIdentifier());
        self::assertSame(self::OUTCOME_DECLARATIONS, $this->subject->getOutcomeDeclarations());
    }
}
