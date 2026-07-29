<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use LogicException;
use PHPUnit\Framework\TestCase;

final class ScorableItemTest extends TestCase
{
    private const QTI_IDENTIFIER = 'itemId';
    private const OUTCOME_DECLARATIONS = [
        ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
        ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
    ];

    private ScorableItem $subject;

    protected function setUp(): void
    {
        $this->subject = new ScorableItem(self::QTI_IDENTIFIER);
    }

    public function testGetId(): void
    {
        self::assertNull($this->subject->getId());
    }

    public function testItCanSetPropertiesViaConstructorProperly(): void
    {
        self::assertEquals(self::QTI_IDENTIFIER, $this->subject->getQtiIdentifier());
    }

    public function testItCanSetAndGetResponses(): void
    {
        self::assertEmpty($this->subject->getResponse());
        $this->subject->setResponse($newResponse = [1, 2, 3]);
        self::assertSame($newResponse, $this->subject->getResponse());
    }

    public function testItCanSetAndGetOutcomeDeclarations(): void
    {
        self::assertEmpty($this->subject->getOutcomeDeclarations());
        $this->subject->setOutcomeDeclarations(self::OUTCOME_DECLARATIONS);
        self::assertSame(self::OUTCOME_DECLARATIONS, $this->subject->getOutcomeDeclarations());
    }

    public function testItCanSetDeliveryExecution(): void
    {
        self::assertSame(
            $this->subject,
            $this->subject->setDeliveryExecution($this->createStub(DeliveryExecution::class))
        );
    }

    public function testItCanSetValidStatus(): void
    {
        foreach (['scheduled', 'pending', 'scored', 'appealScored', 'failed', 'cancelled'] as $status) {
            $this->subject->setStatus($status);
            self::assertSame($status, $this->subject->getStatus());
        }
    }

    public function testItThrowsExceptionOnAttemptToSetInvalidStatus(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            '"INVALID_STATUS" is not on a list of allowed statuses: (scheduled, pending, scored, appealScored, failed, cancelled)'
        );

        $this->subject->setStatus('INVALID_STATUS');
    }
}
