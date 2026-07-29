<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\ScoringEvent;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\ValueObject\TaskType;
use App\Factory\ScoringEventsFactory;
use App\Service\ScoringEvent\ScoringEventsDispatcher;
use oat\generis\test\MockObject;
use OAT\Library\GraderMessengerBridge\Message\Event\ScoringEvent\ScoresSubmittedScoringEvent;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

class ScoringEventsDispatcherTest extends TestCase
{
    private const DELIVERY_EXECUTION_ID = 'deliveryExecutionId';
    private const TENANT_ID = 'tenantId';
    private const TASK_TYPE = 'scoring';
    private const SCORER_ID = 'scorerId';
    private const SCORING_EVENT_NAME = 'scoring_event_name';

    private DeliveryExecution|MockObject $deliveryExecutionMock;
    private ScoringEventsFactory|MockObject $scoringEventsFactoryMock;
    private MessageBusInterface|MockObject $messageBusMock;
    private LoggerInterface|MockObject $loggerMock;
    private ScoringEventsDispatcher $subject;
    public function setUp(): void
    {
        $this->deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $this->deliveryExecutionMock->method('getTenantId')
            ->willReturn(self::TENANT_ID);
        $this->deliveryExecutionMock->method('getTaoIdentifier')
            ->willReturn(self::DELIVERY_EXECUTION_ID);

        $this->scoringEventsFactoryMock = $this->createMock(ScoringEventsFactory::class);
        $this->messageBusMock = $this->createMock(MessageBusInterface::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new ScoringEventsDispatcher(
            $this->scoringEventsFactoryMock,
            $this->messageBusMock,
            $this->loggerMock
        );
    }

    public function testDispatch(): void
    {
        $scoresSubmittedScoringEventMock = $this->createMock(ScoresSubmittedScoringEvent::class);
        $scoresSubmittedScoringEventMock
            ->expects(self::exactly(2))
            ->method('getScoringEventName')
            ->willReturn(self::SCORING_EVENT_NAME);

        $scoresSubmittedScoringEventMock
            ->expects(self::exactly(2))
            ->method('getTenantId')
            ->willReturn(self::TENANT_ID);

        $scoresSubmittedScoringEventMock
            ->expects(self::exactly(2))
            ->method('getDeliveryExecutionId')
            ->willReturn(self::DELIVERY_EXECUTION_ID);

        $this->scoringEventsFactoryMock
            ->expects(self::once())
            ->method('createScoresSubmittedScoringEvent')
            ->with($this->deliveryExecutionMock, self::SCORER_ID, TaskType::fromString(self::TASK_TYPE))
            ->willReturn($scoresSubmittedScoringEventMock);

        $this->messageBusMock
            ->expects(self::never())
            ->method('dispatch')
            ->with($scoresSubmittedScoringEventMock)
        ;

        $this->loggerMock
            ->expects(self::any())
            ->method('debug')
            ->with(
                sprintf(
                    '[T:%s]Scoring event `%s` prepared to be dispatched for DeliveryExecution `%s`',
                    self::TENANT_ID,
                    self::SCORING_EVENT_NAME,
                    self::DELIVERY_EXECUTION_ID
                )
            );

        $this->subject->dispatchScoresSubmitted(
            $this->deliveryExecutionMock,
            self::SCORER_ID,
        self::TASK_TYPE,
            false,
            false,
            false
        );
    }

    public function testFlush(): void
    {
        $scoresSubmittedScoringEventMock = $this->createMock(ScoresSubmittedScoringEvent::class);
        $scoresSubmittedScoringEventMock
            ->expects(self::exactly(2))
            ->method('getScoringEventName')
            ->willReturn(self::SCORING_EVENT_NAME);

        $scoresSubmittedScoringEventMock
            ->expects(self::exactly(2))
            ->method('getTenantId')
            ->willReturn(self::TENANT_ID);

        $scoresSubmittedScoringEventMock
            ->expects(self::exactly(2))
            ->method('getDeliveryExecutionId')
            ->willReturn(self::DELIVERY_EXECUTION_ID);

        $this->scoringEventsFactoryMock
            ->expects(self::once())
            ->method('createScoresSubmittedScoringEvent')
            ->with($this->deliveryExecutionMock, self::SCORER_ID, TaskType::fromString(self::TASK_TYPE))
            ->willReturn($scoresSubmittedScoringEventMock);

        $envelope = new Envelope($scoresSubmittedScoringEventMock);

        $this->messageBusMock
            ->expects(self::once())
            ->method('dispatch')
            ->with($scoresSubmittedScoringEventMock)
            ->willReturn($envelope)
        ;

        $this->loggerMock
            ->expects(self::any())
            ->method('debug')
            ->withConsecutive(
                [sprintf(
                    '[T:%s]Scoring event `%s` prepared to be dispatched for DeliveryExecution `%s`',
                    self::TENANT_ID,
                    self::SCORING_EVENT_NAME,
                    self::DELIVERY_EXECUTION_ID
                )],
                [sprintf(
                    'Flushing `%s` Scoring Events',
                    1,
                )],
                [sprintf(
                    '[T:%s]Scoring event `%s` dispatched for DeliveryExecution `%s`',
                    self::TENANT_ID,
                    self::SCORING_EVENT_NAME,
                    self::DELIVERY_EXECUTION_ID
                )],
                [
                    'Scoring Events flushed'
                ]
            );

        $this->subject->dispatchScoresSubmitted(
            $this->deliveryExecutionMock,
            self::SCORER_ID,
            self::TASK_TYPE,
            false,
            false,
            false
        );

        $this->subject->flush();
    }
}
