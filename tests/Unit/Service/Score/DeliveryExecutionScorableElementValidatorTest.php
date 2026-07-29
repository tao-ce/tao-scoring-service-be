<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Score;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\Exception\ScoringEngineValidatorException;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Service\Score\DeliveryExecutionScorableElementValidator;
use Carbon\Carbon;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class DeliveryExecutionScorableElementValidatorTest extends TestCase
{
    private DeliveryExecutionScorableElementValidator $deliveryExecutionScorableElementValidator;

    /** @var MockObject|DeliveryExecution */
    private MockObject $deliveryExecutionMock;

    /** @var MockObject|AssessmentItemInterface */
    private MockObject $itemMock;

    protected function setUp(): void
    {
        $this->deliveryExecutionScorableElementValidator = new DeliveryExecutionScorableElementValidator();
        $this->deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $this->itemMock = $this->createMock(AssessmentItemInterface::class);

        Carbon::setTestNow('2022-01-01 00:00:00');
    }

    public function testValidateWithoutScorableItem(): void
    {
        $this->expectException(ScoringEngineValidatorException::class);
        $this->expectExceptionMessage('Item `IDENTIFIER` does not exist for delivery execution `TAO_IDENTIFIER`');

        $this->itemMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $this->deliveryExecutionMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');

        $this->deliveryExecutionMock
            ->expects(self::once())
            ->method('getScorableItemById')
            ->willReturn(null);

        $this->deliveryExecutionScorableElementValidator->validate(
            $this->deliveryExecutionMock,
            $this->itemMock
        );
    }

    public function testValidateWithWrongStatus(): void
    {
        $this->expectException(ScoringEngineValidatorException::class);
        $this->expectExceptionMessage('Scorable Element `IDENTIFIER` has no schedule status');

        $scorableItemMock = $this->createMock(ScorableItem::class);
        $scorableItemMock->method('getQtiIdentifier')->willReturn('IDENTIFIER');

        $this->itemMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $this->deliveryExecutionMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');

        $this->deliveryExecutionMock
            ->expects(self::once())
            ->method('getScorableItemById')
            ->willReturn($scorableItemMock);

        $this->deliveryExecutionScorableElementValidator->validate(
            $this->deliveryExecutionMock,
            $this->itemMock
        );
    }
}
