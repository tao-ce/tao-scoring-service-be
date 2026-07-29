<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Factory\ManualResultsMessageFactory;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use OAT\Library\GraderMessengerBridge\Message\ManualResultsMessage;
use PHPUnit\Framework\TestCase;

class ManualResultsMessageFactoryTest extends TestCase
{
    private ManualResultsMessageFactory $subject;

    protected function setUp(): void
    {
        $this->subject = new ManualResultsMessageFactory();
    }

    public function testCreate(): void
    {
        $resultUpdateMock = $this->createMock(AssessmentResultUpdate::class);
        $deliveryExecutionMock = $this->createDeliveryExecutionMock();

        $message = $this->subject->createMessage($resultUpdateMock, $deliveryExecutionMock, null);

        $this->assertInstanceOf(ManualResultsMessage::class, $message);
    }

    private function createDeliveryExecutionMock(): DeliveryExecution
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTenantId')->willReturn('tenant-id');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        return $deliveryExecutionMock;
    }
}
