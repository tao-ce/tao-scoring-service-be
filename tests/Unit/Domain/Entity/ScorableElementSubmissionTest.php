<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableElementSubmission;
use App\Domain\ValueObject\TaskType;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class ScorableElementSubmissionTest extends TestCase
{
    private const SCORER_ID = 'scorer_id';
    private const OUTCOME_DECLARATIONS = [
        ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
        ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
    ];

    private ScorableItem|MockObject $scorableItem;

    private ScorableElementSubmission $subject;

    protected function setUp(): void
    {
        $this->scorableItem = $this->createMock(ScorableItem::class);

        $this->subject = new ScorableElementSubmission(
            self::SCORER_ID,
            TaskType::scoring(),
            self::OUTCOME_DECLARATIONS,
            true,
            true,
            true
        );

        $this->subject->setScorableItem($this->scorableItem);
    }

    public function testGetId(): void
    {
        self::assertNull($this->subject->getId());
    }

    public function testItCanSetPropertiesViaConstructorProperly(): void
    {
        self::assertEquals(self::SCORER_ID, $this->subject->getScorerId());
        self::assertEquals(TaskType::scoring(), $this->subject->getTaskType());
        self::assertEquals($this->scorableItem, $this->subject->getScorableItem());
        self::assertEquals(self::OUTCOME_DECLARATIONS, $this->subject->getOutcomeDeclarations());
        self::assertTrue($this->subject->hasNotEnoughBasisForAssessment());
        self::assertTrue($this->subject->isSuspicious());
        self::assertTrue($this->subject->isAppeal());
    }
}
