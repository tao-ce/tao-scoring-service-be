<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\DeliveryExecutionNotFoundException;
use App\Domain\Message\Event\DeliveryExecutionSubmittedEvent;
use App\MessageHandler\Event\DeliveryExecutionSubmittedEventHandler;
use App\Repository\DeliveryExecutionRepository;
use App\Service\Score\DeliveryExecutionSubmitter;
use Exception;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

abstract class AbstractDeliveryExecutionSubmitterEventHandlerTest extends AbstractMessageHandlerTest
{
    protected const DELIVERY_EXECUTION_ID = 1;

    protected MockObject|DeliveryExecutionRepository $deliveryExecutionRepositoryMock;
    protected MockObject|DeliveryExecutionSubmitter $deliveryExecutionSubmitterMock;
    protected DeliveryExecutionSubmittedEventHandler $deliveryExecutionSubmittedEventHandler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->deliveryExecutionRepositoryMock = $this->createMock(DeliveryExecutionRepository::class);
        $this->deliveryExecutionSubmitterMock = $this->createMock(DeliveryExecutionSubmitter::class);
    }

    public function testHandleMessageWithoutDeliveryExecution(): void
    {
        $this->expectHandlingWillBeTerminated('no delivery execution', false);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->willThrowException(new DeliveryExecutionNotFoundException('no delivery execution'));

        $this->handleMessage();
    }

    public function testHandleMessageFetchingDeliveryExecution(): void
    {
        $this->expectHandlingWillBeTerminated('Error during fetching delivery execution 1 from registry');

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->willThrowException(new Exception('Error'));

        $this->handleMessage();
    }

    public function testHandleMessageSubmitWithWrongStatus(): void
    {

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');
        $deliveryExecutionMock->method('isStatusSending')->willReturn(false);
        $deliveryExecutionMock->method('isCurrent')->willReturn(true);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->willReturn($deliveryExecutionMock);

        $this->loggerMock
            ->expects(self::once())
            ->method('warning')
            ->willReturn(
                sprintf(
                    '[T:%s] Attempt of duplicate submitting of Delivery Execution `TAO_IDENTIFIER`',
                    self::TENANT_ID
                )
            );

        $this->deliveryExecutionSubmitterMock
            ->expects(self::never())
            ->method('submit');

        $this->handleMessage();
    }

    public function testHandleMessageSubmitThrowException(): void
    {
        $this->expectException(UnrecoverableMessageHandlingException::class);
        $this->expectExceptionMessage('Error');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');
        $deliveryExecutionMock->method('isStatusSending')->willReturn(true);
        $deliveryExecutionMock->method('isCurrent')->willReturn(true);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->willReturn($deliveryExecutionMock);

        $this->deliveryExecutionSubmitterMock
            ->expects(self::once())
            ->method('submit')
            ->with($deliveryExecutionMock)
            ->willThrowException(new Exception('Error'));

        $this->handleMessage();
    }

    public function testHandleMessageSubmit(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');
        $deliveryExecutionMock->method('isStatusSending')->willReturn(true);
        $deliveryExecutionMock->method('isCurrent')->willReturn(true);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->willReturn($deliveryExecutionMock);

        $this->deliveryExecutionSubmitterMock
            ->expects(self::once())
            ->method('submit')
            ->with($deliveryExecutionMock);

        $this->handleMessage();
    }

    protected function handleMessage(array $messageArgs = []): void
    {
        if (!count($messageArgs)) {
            $messageArgs = [
                self::TENANT_ID,
                self::DELIVERY_EXECUTION_ID
            ];
        }

        $this->deliveryExecutionSubmittedEventHandler->__invoke(
            $this->createMessage($messageArgs)
        );
    }

    abstract protected function createMessage(array $messageArgs): DeliveryExecutionSubmittedEvent;
}
