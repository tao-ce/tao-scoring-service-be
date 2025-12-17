<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler\Event;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\DeliveryExecutionNotFoundException;
use App\Domain\Exception\DeliveryExecutionStorerException;
use App\Domain\Exception\DeliveryNotFoundException;
use App\Domain\Message\Command\SendAgsScoresCommand;
use App\Domain\Message\Command\SendAgsStatusUpdateCommand;
use App\Factory\DeliveryExecutionFactory;
use OAT\Library\GraderMessengerBridge\Message\Event\DeliveryExecutionFinishedEvent;
use App\MessageHandler\Event\DeliveryExecutionFinishedEventHandler;
use App\Repository\DeliveryExecutionRepository;
use App\Repository\DeliveryRepository;
use App\Service\DeliveryExecution\DeliveryExecutionCreator;
use App\Service\DeliveryExecution\DeliveryExecutionUpdater;
use App\Tests\Unit\MessageHandler\AbstractMessageHandlerTest;
use PHPUnit\Framework\MockObject\MockObject;
use RuntimeException;
use stdClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class DeliveryExecutionFinishedEventHandlerTest extends AbstractMessageHandlerTest
{
    private const TAO_DELIVERY_ID = 'tao-delivery-id';
    private const TAO_DELIVERY_EXECUTION_IDENTIFIER = 'tao-delivery-execution-id';
    private const TAO_DELIVERY_EXECUTION_ATTEMPT = 1;
    private const TAO_TEST_TAKER_IDENTIFIER = 'tao-test-taker-id';
    private const TAO_TEST_TAKER_GROUP_IDENTIFIER = 'group-1';
    private const TAO_TEST_TAKER_GROUP_IDENTIFIERS = [self::TAO_TEST_TAKER_GROUP_IDENTIFIER, 'group-2'];
    private const CLIENT_ID = 'client-id';
    private const ORIGINAL_ISSUER = 'original-issuer';
    private const AGS = ['ags1', 'ags2', 'ags3'];
    private const LOCALE = 'en-EN';

    private MockObject|DeliveryExecutionFinishedEvent $eventMock;
    private MockObject|DeliveryRepository $deliveryRepositoryMock;
    private MockObject|DeliveryExecutionRepository $deliveryExecutionRepositoryMock;
    private MockObject|DeliveryExecutionUpdater $deliveryExecutionUpdaterMock;
    private MockObject|DeliveryExecutionCreator $deliveryExecutionCreatorMock;
    private MockObject|DeliveryExecutionFactory $deliveryExecutionFactoryMock;
    private MockObject|MessageBusInterface $messageBusMock;

    private DeliveryExecutionFinishedEventHandler $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->deliveryRepositoryMock = $this->createMock(DeliveryRepository::class);
        $this->deliveryExecutionRepositoryMock = $this->createMock(DeliveryExecutionRepository::class);
        $this->deliveryExecutionUpdaterMock = $this->createMock(DeliveryExecutionUpdater::class);
        $this->deliveryExecutionCreatorMock = $this->createMock(DeliveryExecutionCreator::class);
        $this->deliveryExecutionFactoryMock = $this->createMock(DeliveryExecutionFactory::class);
        $this->messageBusMock = $this->createMock(MessageBusInterface::class);

        $this->eventMock = $this->createMock(DeliveryExecutionFinishedEvent::class);
        $this->eventMock
            ->method('getTenantId')
            ->willReturn(self::TENANT_ID);
        $this->eventMock
            ->method('getDeliveryId')
            ->willReturn(self::TAO_DELIVERY_ID);
        $this->eventMock
            ->method('getDeliveryExecutionId')
            ->willReturn(self::TAO_DELIVERY_EXECUTION_IDENTIFIER);
        $this->eventMock
            ->method('getTestTakerId')
            ->willReturn(self::TAO_TEST_TAKER_IDENTIFIER);
        $this->eventMock
            ->method('getTestTakerGroupIds')
            ->willReturn(self::TAO_TEST_TAKER_GROUP_IDENTIFIERS);
        $this->eventMock
            ->method('getClientId')
            ->willReturn(self::CLIENT_ID);
        $this->eventMock
            ->method('getOriginalIssuer')
            ->willReturn(self::ORIGINAL_ISSUER);
        $this->eventMock
            ->method('getAgs')
            ->willReturn(self::AGS);
        $this->eventMock
            ->method('getAttempt')
            ->willReturn(self::TAO_DELIVERY_EXECUTION_ATTEMPT);

        $this->eventMock
            ->method('getLocale')
            ->willReturn(self::LOCALE);

        $this->subject = new DeliveryExecutionFinishedEventHandler(
            $this->deliveryRepositoryMock,
            $this->deliveryExecutionRepositoryMock,
            $this->deliveryExecutionUpdaterMock,
            $this->deliveryExecutionCreatorMock,
            $this->deliveryExecutionFactoryMock,
            $this->messageBusMock,
            $this->connectionMock,
            $this->loggerMock
        );
    }

    public function testHandle(): void
    {
        $this->deliveryExecutionRepositoryMock
            ->method('findByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                self::TAO_DELIVERY_EXECUTION_ATTEMPT,
                'tenant-id'
            )
            ->willThrowException(new DeliveryExecutionNotFoundException());

        $this->deliveryExecutionRepositoryMock
            ->method('findMaxAttemptByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                'tenant-id'
            )
            ->willreturn(0);

        $this->deliveryExecutionRepositoryMock
            ->method('findOneBy')
            ->with(
                [
                    'current' => true,
                    'taoIdentifier' => self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                ]
            )
            ->willreturn(null);

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock
            ->method('hasEligibleEngines')
            ->willReturn(true);

        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('findByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_ID,
                'tenant-id'
            )
            ->willReturn($deliveryMock);

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock
            ->method('getId')
            ->willReturn(1);

        $deliveryExecutionMock
            ->method('getTaoIdentifier')
            ->willReturn(self::TAO_DELIVERY_EXECUTION_IDENTIFIER);

        $deliveryExecutionMock
            ->method('getAttempt')
            ->willReturn(self::TAO_DELIVERY_EXECUTION_ATTEMPT);

        $deliveryExecutionMock
            ->method('getLocale')
            ->willReturn(self::LOCALE);

        $this->deliveryExecutionCreatorMock
            ->expects(self::once())
            ->method('create')
            ->with(
                $deliveryMock,
                'tenant-id',
                self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                self::TAO_TEST_TAKER_IDENTIFIER,
                self::TAO_DELIVERY_EXECUTION_ATTEMPT,
                self::LOCALE,
                self::TAO_TEST_TAKER_GROUP_IDENTIFIER,
                self::CLIENT_ID,
                self::ORIGINAL_ISSUER,
                self::AGS,
            )
            ->willReturn($deliveryExecutionMock);

        $this->connectionMock
            ->expects(self::never())
            ->method('rollBack');

        $this->messageBusMock
            ->method('dispatch')
            ->with($this->isInstanceOf(SendAgsScoresCommand::class))
            ->willReturn(new Envelope(new stdClass()));

        $this->handleMessage();
    }

    /** @dataProvider getTestHandlingReprocessingExecutionWithStatusData */
    public function testHandlingReprocessingExecutionWithStatus(string $status): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock
            ->method('getId')
            ->willReturn(1);
        $deliveryExecutionMock
            ->expects(self::once())
            ->method('isStatusPending')
            ->willReturn(true);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                self::TAO_DELIVERY_EXECUTION_ATTEMPT,
                'tenant-id'
            )
            ->willReturn($deliveryExecutionMock);

        $this->deliveryExecutionUpdaterMock
            ->expects(self::once())
            ->method('update')
            ->with(
                $deliveryExecutionMock,
                'tenant-id',
                self::CLIENT_ID,
                self::ORIGINAL_ISSUER,
                self::AGS
            );

        $this->connectionMock
            ->expects(self::never())
            ->method('rollBack');

        $this->messageBusMock
            ->method('dispatch')
            ->with($this->isInstanceOf(SendAgsScoresCommand::class))
            ->willReturn(new Envelope(new stdClass()));

        $this->handleMessage();
    }

    public function getTestHandlingReprocessingExecutionWithStatusData(): array
    {
        return [
            'pending' => [DeliveryExecution::STATUS_PENDING],
            'sent' => [DeliveryExecution::STATUS_SENT],
        ];
    }

    public function testHandlingFailedIfDeliveryCannotBeFetched(): void
    {
        $this->loggerMock->expects(self::once())->method('warning')->with(
            sprintf(
                '[T:%s] Unable to get delivery `%s` from database: %s',
                self::TENANT_ID,
                self::TAO_DELIVERY_ID,
                DeliveryNotFoundException::fromFindByTaoIdentifier(
                    self::TAO_DELIVERY_ID,
                    self::TENANT_ID)->getMessage()
            )
        );

        $this->loggerMock->expects(self::any())->method('debug')->withConsecutive(
            ['Handling message'],
            [
                sprintf(
                    '[T:%s] Processing of Delivery Execution `%s`',
                    self::TENANT_ID,
                    self::TAO_DELIVERY_EXECUTION_IDENTIFIER)
            ],
            [
                sprintf(
                    'Unrecoverable exception: Delivery with ID `%s` does not exist at tenant `%s`',
                    self::TAO_DELIVERY_ID,
                    self::TENANT_ID)
            ]
        );

        $this->deliveryExecutionRepositoryMock
            ->method('findByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                self::TAO_DELIVERY_EXECUTION_ATTEMPT,
                self::TENANT_ID
            )
            ->willThrowException(new DeliveryExecutionNotFoundException());

        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('findByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_ID,
                self::TENANT_ID
            )
            ->willThrowException(
                DeliveryNotFoundException::fromFindByTaoIdentifier(self::TAO_DELIVERY_ID, self::TENANT_ID)
            );

        $this->handleMessage();
    }

    public function testHandlingWillTerminateOnNewerAttemptFound()
    {
        $this->deliveryExecutionRepositoryMock
            ->method('findByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                self::TAO_DELIVERY_EXECUTION_ATTEMPT,
                'tenant-id'
            )
            ->willThrowException(new DeliveryExecutionNotFoundException());


        $this->deliveryExecutionRepositoryMock
            ->method('findMaxAttemptByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                'tenant-id'
            )
            ->willreturn(self::TAO_DELIVERY_EXECUTION_ATTEMPT + 1);

        $this->deliveryExecutionRepositoryMock
            ->method('findOneBy')
            ->with(
                [
                    'current' => true,
                    'taoIdentifier' => self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                ]
            )
            ->willreturn(null);

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock
            ->method('hasEligibleEngines')
            ->willReturn(true);

        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('findByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_ID,
                'tenant-id'
            )
            ->willReturn($deliveryMock);

        $this->deliveryExecutionCreatorMock
            ->expects(self::never())
            ->method('create');

        $this->loggerMock->expects(self::any())->method('debug')->withConsecutive(
            ['Handling message'],
            [
                sprintf(
                    '[T:%s] Processing of Delivery Execution `%s`',
                    self::TENANT_ID,
                    self::TAO_DELIVERY_EXECUTION_IDENTIFIER)
            ],
            [
                sprintf(
                    'DeliveryExecution %s has a newer attempt then %s, skipping',
                    self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                    self::TAO_DELIVERY_EXECUTION_ATTEMPT
                )
            ]
        );

        $this->handleMessage();
    }

    public function testHandlingTerminatedIfDeliveryExecutionCannotBeCreated(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('cannot create');

        $this->deliveryExecutionRepositoryMock
            ->method('findByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                self::TAO_DELIVERY_EXECUTION_ATTEMPT,
                'tenant-id'
            )
            ->willThrowException(new DeliveryExecutionNotFoundException());

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock
            ->method('hasEligibleEngines')
            ->willReturn(true);

        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('findByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_ID,
                'tenant-id'
            )
            ->willReturn($deliveryMock);

        $this->deliveryExecutionCreatorMock
            ->expects(self::once())
            ->method('create')
            ->with(
                $deliveryMock,
                'tenant-id',
                self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                self::TAO_TEST_TAKER_IDENTIFIER,
                self::TAO_DELIVERY_EXECUTION_ATTEMPT,
                self::LOCALE,
                self::TAO_TEST_TAKER_GROUP_IDENTIFIER,
                self::CLIENT_ID,
                self::ORIGINAL_ISSUER,
                self::AGS
            )
            ->willThrowException(new RuntimeException('cannot create'));

        $this->handleMessage();
    }

    public function testItSkipsItemIfNoMatchingScoringEngineWasFound(): void
    {

        $this->deliveryExecutionRepositoryMock
            ->method('findByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                self::TAO_DELIVERY_EXECUTION_ATTEMPT,
                'tenant-id'
            )
            ->willThrowException(new DeliveryExecutionNotFoundException());

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock
            ->method('hasEligibleEngines')
            ->willReturn(true);

        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('findByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_ID,
                'tenant-id'
            )
            ->willReturn($deliveryMock);

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock
            ->method('getId')
            ->willReturn(1);

        $this->deliveryExecutionCreatorMock
            ->expects(self::once())
            ->method('create')
            ->with(
                $deliveryMock,
                'tenant-id',
                self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                self::TAO_TEST_TAKER_IDENTIFIER,
                self::TAO_DELIVERY_EXECUTION_ATTEMPT,
                self::LOCALE,
                self::TAO_TEST_TAKER_GROUP_IDENTIFIER,
                self::CLIENT_ID,
                self::ORIGINAL_ISSUER,
                self::AGS
            )
            ->willReturn($deliveryExecutionMock);

        $this->connectionMock
            ->expects(self::never())
            ->method('rollBack');

        $this->messageBusMock
            ->method('dispatch')
            ->with($this->isInstanceOf(SendAgsScoresCommand::class))
            ->willReturn(new Envelope(new stdClass()));

        $this->handleMessage();
    }

    public function testItFailsWhenNoEligibleEnginesWereFound(): void
    {
        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                self::TAO_DELIVERY_EXECUTION_ATTEMPT,
                'tenant-id'
            )
            ->willThrowException(new DeliveryExecutionNotFoundException());

        $deliveryMock = $this->createMock(Delivery::class);

        $deliveryMock
            ->expects(self::once())
            ->method('hasEligibleEngines')
            ->willReturn(false);

        $deliveryMock
            ->expects(self::once())
            ->method('getTaoIdentifier');

        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('findByTaoIdentifier')
            ->with(self::TAO_DELIVERY_ID, 'tenant-id')
            ->willReturn($deliveryMock);

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);

        $this->deliveryExecutionFactoryMock
            ->expects(self::once())
            ->method('createDeliveryExecution')
            ->willReturn($deliveryExecutionMock);

        $this->messageBusMock
            ->expects(self::once())
            ->method('dispatch')
            ->with($this->isInstanceOf(SendAgsStatusUpdateCommand::class))
            ->willReturn(new Envelope(new stdClass()));

        $this->handleMessage();
    }

    public function testItIsUnrecoverable(): void
    {
        $this->deliveryExecutionRepositoryMock
            ->method('findByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_EXECUTION_IDENTIFIER,
                self::TAO_DELIVERY_EXECUTION_ATTEMPT,
                'tenant-id'
            )
            ->willThrowException(new DeliveryExecutionNotFoundException());

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock
            ->method('hasEligibleEngines')
            ->willReturn(true);

        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('findByTaoIdentifier')
            ->with(
                self::TAO_DELIVERY_ID,
                'tenant-id'
            )
            ->willReturn($deliveryMock);

        $this->deliveryExecutionCreatorMock
            ->expects(self::once())
            ->method('create')
            ->willThrowException(new DeliveryExecutionStorerException('Error', 0, null, false));

        $this->connectionMock
            ->expects(self::never())
            ->method('commit');

        $this->connectionMock
            ->expects(self::never())
            ->method('rollBack');

        $this->messageBusMock
            ->expects(self::never())
            ->method('dispatch');

        $this->handleMessage();
    }

    /** @noinspection PhpUnhandledExceptionInspection */
    protected function handleMessage(array $messageArgs = []): void
    {
        $this->subject->__invoke($this->eventMock);
    }
}
