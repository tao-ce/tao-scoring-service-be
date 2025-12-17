<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\DeliveryExecution;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Factory\DeliveryExecutionSubmittedEventFactory;
use App\Repository\DeliveryExecutionRepository;
use App\Service\DeliveryExecution\DeliveryExecutionSchedulesDispatcher;
use App\Service\DeliveryExecution\DeliveryExecutionStatusUpdater;
use Carbon\Carbon;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class DeliveryExecutionSchedulesDispatcherTest extends TestCase
{
    /** @var MockObject|DeliveryExecutionRepository */
    private MockObject $deliveryExecutionRepositoryMock;

    /** @var MockObject|DeliveryExecutionSubmittedEventFactory */
    private MockObject $deliveryExecutionSubmittedEventFactoryMock;

    /** @var MockObject|DeliveryExecutionStatusUpdater */
    private MockObject $deliveryExecutionStatusUpdaterMock;

    /** @var MockObject|MessageBusInterface */
    private MockObject $messageBusMock;

    private DeliveryExecutionSchedulesDispatcher $deliveryExecutionSchedulesDispatcher;

    protected function setUp(): void
    {
        $this->deliveryExecutionRepositoryMock = $this->createMock(DeliveryExecutionRepository::class);
        $this->deliveryExecutionSubmittedEventFactoryMock = $this->createMock(
            DeliveryExecutionSubmittedEventFactory::class
        );
        $this->deliveryExecutionStatusUpdaterMock = $this->createMock(DeliveryExecutionStatusUpdater::class);
        $this->messageBusMock = $this->createMock(MessageBusInterface::class);

        $this->deliveryExecutionSchedulesDispatcher = new DeliveryExecutionSchedulesDispatcher(
            $this->deliveryExecutionRepositoryMock,
            $this->deliveryExecutionSubmittedEventFactoryMock,
            $this->deliveryExecutionStatusUpdaterMock,
            $this->messageBusMock
        );

        Carbon::setTestNow('2022-01-01 00:00:00');
    }

    public function testDispatchSchedulesWithLimit(): void
    {

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTenantId')->willReturn('TENANT_ID');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getId')->willReturn(1);
        $deliveryExecutionMock->method('getTenantId')->willReturn('TENANT_ID');
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findAllByScorableItemSchedule')
            ->with(Carbon::now(), 10)
            ->willReturn([$deliveryExecutionMock]);

        $envelope = new Envelope(new stdClass());

        $this->messageBusMock
            ->expects(self::once())
            ->method('dispatch')
            ->willReturn($envelope);

        $this->deliveryExecutionSubmittedEventFactoryMock
            ->expects(self::once())
            ->method('createFrom')
            ->with($deliveryExecutionMock)
            ->willReturn($envelope);

        $this->deliveryExecutionStatusUpdaterMock
            ->expects(self::once())
            ->method('updateStatusToSending')
            ->with($deliveryExecutionMock);

        $this->deliveryExecutionSchedulesDispatcher->dispatchSchedules(10);
    }
}
