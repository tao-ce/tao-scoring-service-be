<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\DeliveryExecution;

use App\Domain\Entity\DeliveryExecution;
use App\Repository\DeliveryExecutionRepository;
use App\Service\DeliveryExecution\DeliveryExecutionStatusUpdater;
use App\Service\DeliveryExecution\DeliveryExecutionStorer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class DeliveryExecutionStatusUpdaterTest extends TestCase
{
    /** @var DeliveryExecutionStorer|MockObject */
    private DeliveryExecutionStorer $deliveryExecutionStorerMock;
    /** @var LoggerInterface|MockObject */
    private LoggerInterface $loggerMock;
    private DeliveryExecutionStatusUpdater $subject;

    public function setUp(): void
    {
        $this->deliveryExecutionStorerMock = $this->createMock(DeliveryExecutionStorer::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new DeliveryExecutionStatusUpdater(
            $this->deliveryExecutionStorerMock,
            $this->loggerMock
        );
    }

    public function testItCatSetDeliveryExecutionStatusToPending(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);

        $deliveryExecutionMock
            ->expects(self::once())
            ->method('setStatus')
            ->with(DeliveryExecution::STATUS_PENDING);

        $this->deliveryExecutionStorerMock
            ->expects(self::once())
            ->method('store')
            ->with($deliveryExecutionMock);

        $this->subject->updateStatusToPending($deliveryExecutionMock);
    }

    public function testItCatSetDeliveryExecutionStatusToSending(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);

        $deliveryExecutionMock
            ->expects(self::once())
            ->method('setStatus')
            ->with(DeliveryExecution::STATUS_SENDING);

        $this->deliveryExecutionStorerMock
            ->expects(self::once())
            ->method('store')
            ->with($deliveryExecutionMock);

        $this->subject->updateStatusToSending($deliveryExecutionMock);
    }

    public function testItCatSetDeliveryExecutionStatusToSent(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);

        $deliveryExecutionMock
            ->expects(self::once())
            ->method('setStatus')
            ->with(DeliveryExecution::STATUS_SENT);

        $this->deliveryExecutionStorerMock
            ->expects(self::once())
            ->method('store')
            ->with($deliveryExecutionMock);

        $this->subject->updateStatusToSent($deliveryExecutionMock);
    }

    public function testItCatSetDeliveryExecutionStatusToCalculation(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);

        $deliveryExecutionMock
            ->expects(self::once())
            ->method('setStatus')
            ->with(DeliveryExecution::STATUS_CALCULATION);

        $this->deliveryExecutionStorerMock
            ->expects(self::once())
            ->method('store')
            ->with($deliveryExecutionMock);

        $this->subject->updateStatusToCalculation($deliveryExecutionMock);
    }

    public function testItCatSetDeliveryExecutionStatusToSubmitted(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);

        $deliveryExecutionMock
            ->expects(self::once())
            ->method('setStatus')
            ->with(DeliveryExecution::STATUS_SUBMITTED);

        $this->deliveryExecutionStorerMock
            ->expects(self::once())
            ->method('store')
            ->with($deliveryExecutionMock);

        $this->subject->updateStatusToSubmitted($deliveryExecutionMock);
    }

    public function testItCatSetDeliveryExecutionStatusToCompleted(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);

        $deliveryExecutionMock
            ->expects(self::once())
            ->method('setStatus')
            ->with(DeliveryExecution::STATUS_COMPLETED);

        $this->deliveryExecutionStorerMock
            ->expects(self::once())
            ->method('store')
            ->with($deliveryExecutionMock);

        $this->subject->updateStatusToCompleted($deliveryExecutionMock);
    }

    public function testItCatSetDeliveryExecutionStatusToError(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);

        $deliveryExecutionMock
            ->expects(self::once())
            ->method('setStatus')
            ->with(DeliveryExecution::STATUS_ERROR);

        $this->deliveryExecutionStorerMock
            ->expects(self::once())
            ->method('store')
            ->with($deliveryExecutionMock);

        $this->subject->updateStatusToError($deliveryExecutionMock);
    }

    public function testItDoesNothingOnAttemptToSetSameStatus(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);

        $deliveryExecutionMock
            ->method('getStatus')
            ->willReturn(DeliveryExecution::STATUS_SUBMITTED);

        $deliveryExecutionMock
            ->expects(self::never())
            ->method('setStatus');

        $this->deliveryExecutionStorerMock
            ->expects(self::never())
            ->method('store');

        $this->subject->updateStatusToSubmitted($deliveryExecutionMock);
    }
}
