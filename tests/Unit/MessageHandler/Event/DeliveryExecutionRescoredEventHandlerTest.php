<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler\Event;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\DeliveryExecutionNotFoundException;
use App\Domain\Message\Command\SendAgsScoresCommand;
use App\Domain\Message\Event\DeliveryExecutionRescoredEvent;
use App\MessageHandler\Event\DeliveryExecutionRescoredEventHandler;
use App\Qti\AssessmentResult\Update\Calculation\AssessmentResultCalculator;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Repository\DeliveryExecutionRepository;
use App\Scoring\Strategy\ScoringStrategyManager;
use App\Service\DeliveryExecution\DeliveryExecutionStatusUpdater;
use App\Service\Result\ResultSubmitterRegistry;
use App\Tests\Unit\MessageHandler\AbstractMessageHandlerTest;
use Carbon\Carbon;
use PHPUnit\Framework\MockObject\MockObject;
use qtism\data\storage\xml\XmlStorageException;
use RuntimeException;
use stdClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use DomainException;

class DeliveryExecutionRescoredEventHandlerTest extends AbstractMessageHandlerTest
{
    private const DELIVERY_EXECUTION_ID = 12345;
    private const DELIVERY_EXECUTION_TAO_ID = 'delivery-execution-tao-id';

    private MockObject|DeliveryExecutionRepository $deliveryExecutionRepositoryMock;
    private MockObject|ScoringStrategyManager $scoringStrategyManagerMock;
    private MockObject|AssessmentResultCalculator $resultCalculatorMock;
    private MockObject|DeliveryExecutionStatusUpdater $deliveryExecutionStatusUpdaterMock;
    private MockObject|ResultSubmitterRegistry $resultSubmitterRegistryMock;
    private MockObject|DeliveryExecution $deliveryExecutionMock;
    private MockObject|MessageBusInterface $messageBusMock;
    private DeliveryExecutionRescoredEventHandler $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->deliveryExecutionRepositoryMock = $this->createMock(DeliveryExecutionRepository::class);
        $this->scoringStrategyManagerMock = $this->createMock(ScoringStrategyManager::class);
        $this->resultCalculatorMock = $this->createMock(AssessmentResultCalculator::class);
        $this->deliveryExecutionStatusUpdaterMock = $this->createMock(DeliveryExecutionStatusUpdater::class);
        $this->resultSubmitterRegistryMock = $this->createMock(ResultSubmitterRegistry::class);
        $this->messageBusMock = $this->createMock(MessageBusInterface::class);


        $this->deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $this->deliveryExecutionMock->method('getId')->willReturn(self::DELIVERY_EXECUTION_ID);
        $this->deliveryExecutionMock->method('getTaoIdentifier')->willReturn(self::DELIVERY_EXECUTION_TAO_ID);
        $this->deliveryExecutionMock->method('getAssessmentResultPath')->willReturn('assessmentResultPath');
        $this->deliveryExecutionMock->method('isCompletelyScored')->willReturn(true);
        $this->deliveryExecutionMock->method('isStatusCalculating')->willReturn(true);
        $this->deliveryExecutionMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $this->deliveryExecutionMock->method('isCurrent')->willReturn(true);

        $this->subject = new DeliveryExecutionRescoredEventHandler(
            $this->deliveryExecutionRepositoryMock,
            $this->scoringStrategyManagerMock,
            $this->resultCalculatorMock,
            $this->deliveryExecutionStatusUpdaterMock,
            $this->resultSubmitterRegistryMock,
            $this->messageBusMock,
            $this->connectionMock,
            $this->loggerMock
        );
    }

    public function testNormalHandling(): void
    {
        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->with(self::DELIVERY_EXECUTION_ID, self::TENANT_ID)
            ->willReturn($this->deliveryExecutionMock);

        $this->deliveryExecutionMock->method('isCurrent')->willReturn(true);
        $this->deliveryExecutionMock->method('isStatusCalculating')->willReturn(true);

        $this->deliveryExecutionMock
            ->expects($this->once())
            ->method('getLtiAgsClaim')
            ->willReturn(['ags' => 'claim']);

        $resultUpdate = new AssessmentResultUpdate('source-id', Carbon::now());


        $this->resultCalculatorMock
            ->expects(self::once())
            ->method('recalculateResults')
            ->with($this->deliveryExecutionMock)
            ->willReturn($resultUpdate);

        $this->resultSubmitterRegistryMock
            ->expects(self::once())
            ->method('submitResult')
            ->with($resultUpdate, $this->deliveryExecutionMock);

        $this->deliveryExecutionStatusUpdaterMock
            ->expects(self::once())
            ->method('updateStatusToSubmitted')
            ->with($this->deliveryExecutionMock);

        $this->loggerMock
            ->expects(self::atLeastOnce())
            ->method('info');

        $this->messageBusMock
            ->expects($this->once())
            ->method('dispatch')
            ->with($this->isInstanceOf(SendAgsScoresCommand::class))
            ->willReturn(new Envelope(new stdClass()));

        $this->handleMessage();
    }

    public function testHandlingTerminatedOnDeliveryExecutionFetchingError(): void
    {
        $expectedMsg = sprintf(
            '[T:%s] Error during lookup of delivery execution with ID `%d`: fetching error',
            self::TENANT_ID,
            self::DELIVERY_EXECUTION_ID
        );

        self::expectException(DeliveryExecutionNotFoundException::class);
        self::expectExceptionMessage($expectedMsg);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->with(self::DELIVERY_EXECUTION_ID, self::TENANT_ID)
            ->willThrowException(new DeliveryExecutionNotFoundException(
                $expectedMsg)
            );

        $this->handleMessage();
    }

    public function testHandlingTerminatedOnResultXmlReadFromStorageError(): void
    {
        $expectedMsg = sprintf(
            '[T:%s] Error at recalculating results for delivery execution `%s`: %s',
            self::TENANT_ID,
            self::DELIVERY_EXECUTION_TAO_ID,
            'storage error'
        );

        self::expectException(XmlStorageException::class);
        self::expectExceptionMessage($expectedMsg);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->with(self::DELIVERY_EXECUTION_ID, self::TENANT_ID)
            ->willReturn($this->deliveryExecutionMock);

        $this->resultCalculatorMock
            ->expects(self::once())
            ->method('recalculateResults')
            ->with($this->deliveryExecutionMock)
            ->willThrowException(new XmlStorageException($expectedMsg));

        $this->handleMessage();
    }

    public function testHandlingTerminatedOnResultSubmissionError(): void
    {
        $expectedMsg = sprintf(
            '[T:%s] Failed submitting results for delivery execution `%s`: %s',
            self::TENANT_ID,
            self::DELIVERY_EXECUTION_TAO_ID,
            'submission error'
        );

        self::expectException(RuntimeException::class);
        self::expectExceptionMessage($expectedMsg);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->with(self::DELIVERY_EXECUTION_ID, self::TENANT_ID)
            ->willReturn($this->deliveryExecutionMock);

        $resultUpdate = new AssessmentResultUpdate('source-id', Carbon::now());

        $this->resultCalculatorMock
            ->expects(self::once())
            ->method('recalculateResults')
            ->with($this->deliveryExecutionMock)
            ->willReturn($resultUpdate);

        $this->resultSubmitterRegistryMock
            ->expects(self::once())
            ->method('submitResult')
            ->with($resultUpdate, $this->deliveryExecutionMock)
            ->willThrowException(new RuntimeException($expectedMsg));

        $this->deliveryExecutionStatusUpdaterMock
            ->expects(self::once())
            ->method('updateStatusToError')
            ->with($this->deliveryExecutionMock);

        $this->deliveryExecutionStatusUpdaterMock
            ->expects(self::never())
            ->method('updateStatusToSubmitted');

        $this->handleMessage();
    }

    public function testHandlingTerminatedOnUpdatingDeliveryExecutionStatusError(): void
    {
        $expectedMsg = sprintf(
            '[T:%s] Error during updating a status of delivery execution `%s`: saving error',
            self::TENANT_ID,
            self::DELIVERY_EXECUTION_TAO_ID
        );

        self::expectException(RuntimeException::class);
        self::expectExceptionMessage($expectedMsg);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->with(self::DELIVERY_EXECUTION_ID, self::TENANT_ID)
            ->willReturn($this->deliveryExecutionMock);

        $resultUpdate = new AssessmentResultUpdate('source-id', Carbon::now());

        $this->resultCalculatorMock
            ->expects(self::once())
            ->method('recalculateResults')
            ->with($this->deliveryExecutionMock)
            ->willReturn($resultUpdate);

        $this->resultSubmitterRegistryMock
            ->expects(self::once())
            ->method('submitResult')
            ->with($resultUpdate, $this->deliveryExecutionMock);

        $this->deliveryExecutionStatusUpdaterMock
            ->expects(self::once())
            ->method('updateStatusToSubmitted')
            ->willThrowException(new RuntimeException($expectedMsg));

        $this->handleMessage();
    }

    public function testItWontProcessIfDeliveryExecutionNotScoredCompletelyYet(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn(self::DELIVERY_EXECUTION_TAO_ID);
        $deliveryExecutionMock->method('isCurrent')->willReturn(true);
        $deliveryExecutionMock->method('isStatusCalculating')->willReturn(true);
        $deliveryExecutionMock->method('isCompletelyScored')->willReturn(false);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->with(self::DELIVERY_EXECUTION_ID, self::TENANT_ID)
            ->willReturn($deliveryExecutionMock);

        $this->resultCalculatorMock
            ->expects(self::never())
            ->method('recalculateResults');

        $this->resultSubmitterRegistryMock
            ->expects(self::never())
            ->method('submitResult');

        $this->deliveryExecutionStatusUpdaterMock
            ->expects(self::never())
            ->method('updateStatusToSubmitted');

        $this->deliveryExecutionStatusUpdaterMock
            ->expects(self::once())
            ->method('updateStatusToSent');

        $this->loggerMock
            ->expects(self::once())
            ->method('info')
            ->with(
                    sprintf(
                        '[T:%s] Delivery execution `%s` is not completely scored',
                        self::TENANT_ID,
                        self::DELIVERY_EXECUTION_TAO_ID
                    ),
            );

        $this->handleMessage();
    }

    public function testItWontProcessIfDeliveryExecutionHasWrongStatus(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn('TAO-IDENTIFIER');
        $deliveryExecutionMock->method('getStatus')->willReturn('error');
        $deliveryExecutionMock->method('isCurrent')->willReturn(true);
        $deliveryExecutionMock->method('isStatusCalculating')->willReturn(false);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->with(self::DELIVERY_EXECUTION_ID, self::TENANT_ID)
            ->willReturn($deliveryExecutionMock);

        $this->resultCalculatorMock
            ->expects(self::never())
            ->method('recalculateResults');

        $this->resultSubmitterRegistryMock
            ->expects(self::never())
            ->method('submitResult');

        $this->deliveryExecutionStatusUpdaterMock
            ->expects(self::never())
            ->method('updateStatusToSubmitted');

        $expectedMsg = sprintf(
            '[T:%s] Invalid DeliveryExecutionStatus',
            self::TENANT_ID
        );

        self::expectException(DomainException::class);
        self::expectExceptionMessage($expectedMsg);

        $this->handleMessage();
    }

    public function testItWontProcessIfDeliveryExecutionNotCurrent(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn(self::DELIVERY_EXECUTION_TAO_ID);
        $deliveryExecutionMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $deliveryExecutionMock->method('isCurrent')->willReturn(false);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->with(self::DELIVERY_EXECUTION_ID, self::TENANT_ID)
            ->willReturn($deliveryExecutionMock);

        $this->resultCalculatorMock
            ->expects(self::never())
            ->method('recalculateResults');

        $this->resultSubmitterRegistryMock
            ->expects(self::never())
            ->method('submitResult');

        $this->deliveryExecutionStatusUpdaterMock
            ->expects(self::never())
            ->method('updateStatusToSubmitted');

        $this->loggerMock
            ->expects(self::once())
            ->method('info')
            ->with(
                sprintf(
                    '[T:%s] Delivery execution `%s` is not current, skipping DeliveryExecutionRescoredEvent handling',
                    self::TENANT_ID,
                    self::DELIVERY_EXECUTION_TAO_ID
                )
            );

        $this->handleMessage();
    }

    /** @noinspection PhpUnhandledExceptionInspection */
    protected function handleMessage(array $messageArgs = []): void
    {
        $message = new DeliveryExecutionRescoredEvent(self::TENANT_ID, self::DELIVERY_EXECUTION_ID);
        $this->subject->__invoke($message);
    }
}
