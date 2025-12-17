<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler\Command;

use App\Ags\AgsScoreSender;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Message\Command\SendAgsStatusUpdateCommand;
use App\MessageHandler\Command\SendAgsStatusUpdateCommandHandler;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class SendAgsStatusUpdateCommandHandlerTest extends TestCase
{
    private const TAO_DELIVERY_EXECUTION_ID = 'tao-delivery-execution-id';
    private MockObject|AgsScoreSender $agsScoreSenderMock;
    private MockObject|LoggerInterface $loggerMock;
    private SendAgsStatusUpdateCommandHandler $sendAgsStatusUpdateCommandHandler;

    public function setUp(): void
    {
        $this->agsScoreSenderMock = $this->createMock(AgsScoreSender::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->sendAgsStatusUpdateCommandHandler = new SendAgsStatusUpdateCommandHandler(
            $this->agsScoreSenderMock,
            $this->loggerMock
        );
    }

    public function testAGSClaimIsNotDefined(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);

        $deliveryExecutionMock
            ->expects(self::once())
            ->method('getLtiAgsClaim')
            ->willReturn([]);

        $deliveryExecutionMock
            ->expects(self::once())
            ->method('getTaoIdentifier')
            ->willReturn(self::TAO_DELIVERY_EXECUTION_ID);

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with(
                sprintf(
                    'AGS claim is not defined for the Delivery Execution with Tao Identifier %d',
                    self::TAO_DELIVERY_EXECUTION_ID)
            );

        $this->sendAgsStatusUpdateCommandHandler->__invoke(
            new SendAgsStatusUpdateCommand($deliveryExecutionMock)
        );
    }

    public function testSendingAGS(): void
    {

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock
            ->expects(self::once())
            ->method('getLtiAgsClaim')
            ->willReturn(['scope' => true]);

        $deliveryExecutionMock
            ->expects(self::once())
            ->method('getTaoIdentifier')
            ->willReturn(self::TAO_DELIVERY_EXECUTION_ID);


        $this->agsScoreSenderMock
            ->expects(self::once())
            ->method('send')
            ->with($deliveryExecutionMock, null, null);

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with(
                sprintf(
                    'Done sending AGS status update for Delivery Execution with Tao Identifier `%d`',
                    self::TAO_DELIVERY_EXECUTION_ID)
            );

        $this->sendAgsStatusUpdateCommandHandler->__invoke(
            new SendAgsStatusUpdateCommand($deliveryExecutionMock)
        );
    }
}
