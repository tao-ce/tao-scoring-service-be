<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Factory\DeliveryExecutionSubmittedEventFactory;
use App\Factory\MessageFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Messenger\Envelope;

final class DeliveryExecutionSubmittedEventFactoryTest extends TestCase
{

    private MockObject|MessageFactory $messageFactoryMock;
    private DeliveryExecutionSubmittedEventFactory $deliveryExecutionSubmittedEventFactory;

    protected function setUp(): void
    {
        $this->messageFactoryMock = $this->createMock(MessageFactory::class);

        $this->deliveryExecutionSubmittedEventFactory = new DeliveryExecutionSubmittedEventFactory(
            $this->messageFactoryMock
        );
    }

    public function testCreateFromWithTenantSolar(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTenantId')->willReturn('TENANT-ID');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);
        $deliveryExecutionMock->method('getTenantId')->willReturn('TENANT-ID');
        $deliveryExecutionMock->method('getId')->willReturn(1);

        $envelope = new Envelope(new stdClass());

        $this->messageFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with('App\Domain\Message\Event\SolarDeliveryExecutionSubmittedEvent', ['TENANT-ID', 1])
            ->willReturn($envelope);

        self::assertSame(
            $envelope,
            $this->deliveryExecutionSubmittedEventFactory->createFrom($deliveryExecutionMock)
        );
    }

}
