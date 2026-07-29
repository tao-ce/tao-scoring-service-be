<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Domain\Entity\ScorableItem;
use App\Domain\ValueObject\TaskType;
use App\Factory\ScorableElementSubmissionFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class ScorableElementSubmissionFactoryTest extends TestCase
{
    private const SCORER_ID = 'scorer_id';
    private const OUTCOME_DECLARATIONS = [
        ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
        ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
    ];
    private ScorableItem|MockObject $scorableItem;
    private ScorableElementSubmissionFactory $subject;

    protected function setUp(): void
    {
        $this->subject = new ScorableElementSubmissionFactory();
        $this->scorableItem = $this->createMock(ScorableItem::class);
    }

    public function testCreateScorableElementSubmission(): void
    {
        $scorableItem = $this->subject->createScorableItemSubmission(
            self::SCORER_ID,
            TaskType::scoring()->asString(),
            $this->scorableItem,
            true,
            true,
            self::OUTCOME_DECLARATIONS,
            true,
            false,
        );

        self::assertEquals(self::SCORER_ID, $scorableItem->getScorerId());
        self::assertEquals(TaskType::scoring(), $scorableItem->getTaskType());
        self::assertEquals($this->scorableItem, $scorableItem->getScorableItem());
        self::assertEquals(self::OUTCOME_DECLARATIONS, $scorableItem->getOutcomeDeclarations());
        self::assertTrue($scorableItem->hasNotEnoughBasisForAssessment());
        self::assertTrue($scorableItem->isSuspicious());
        self::assertTrue($scorableItem->isAppeal());
    }
}
