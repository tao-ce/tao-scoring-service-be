<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Result\Submitter;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Factory\ManualResultsMessageFactory;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Service\Result\Submitter\SolarResultSubmitter;
use OAT\Library\GraderMessengerBridge\Message\ManualResultsMessage;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

class SolarResultSubmitterTest extends TestCase
{
    /** @var ManualResultsMessageFactory|MockObject */
    private $factoryMock;

    /** @var MessageBusInterface|MockObject */
    private $messageBusMock;

    /** @var SolarResultSubmitter */
    private $subject;

    protected function setUp(): void
    {
        $this->factoryMock = $this->createMock(ManualResultsMessageFactory::class);
        $this->messageBusMock = $this->createMock(MessageBusInterface::class);

        $this->subject = new SolarResultSubmitter(
            $this->factoryMock,
            $this->messageBusMock,
            $this->createMock(LoggerInterface::class)
        );
    }

    public function testItCanSubmitSolarDeliveryExecution(): void
    {
        self::assertTrue($this->subject->canSubmit($this->createDeliveryExecutionMock(true)));
    }

    public function testItCanSubmitResult(): void
    {
        $resultUpdateMock = $this->createMock(AssessmentResultUpdate::class);
        $deliveryExecutionMock = $this->createDeliveryExecutionMock(true);
        $messageMock = $this->createMock(ManualResultsMessage::class);

        $this->factoryMock
            ->expects(self::once())
            ->method('createMessage')
            ->with($resultUpdateMock, $deliveryExecutionMock)
            ->willReturn($messageMock);

        $this->messageBusMock->expects(self::once())
            ->method('dispatch')
            ->with($messageMock)
            ->willReturn(new Envelope($messageMock));

        $this->subject->submit($resultUpdateMock, $deliveryExecutionMock, null);
    }

    private function createDeliveryExecutionMock(bool $isSolar): DeliveryExecution
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTenantId')->willReturn('tenant-id');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        return $deliveryExecutionMock;
    }
}
