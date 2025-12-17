<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler\Command;

use App\Factory\MessageFactory;
use App\MessageHandler\Command\SendScoresCommandHandler;
use App\Repository\DeliveryExecutionRepository;
use App\Repository\ScorableItemSubmissionRepository;
use App\Scoring\Factory\ScorableItemScoreCollectionFactory;
use App\Service\DeliveryExecution\DeliveryExecutionStatusUpdater;
use App\Service\ScorableItemSubmission\ScorableItemSubmissionCreator;
use App\Service\ScoringEvent\ScoringEventsDispatcher;
use App\Tests\Unit\MessageHandler\AbstractMessageHandlerTest;
use OAT\Library\GraderMessengerBridge\Message\Command\SendScoresCommand;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

class SendScoresCommandHandlerTest extends AbstractMessageHandlerTest
{
    private const SCORER_ID = 'scorer_id';
    private const DELIVERY_ID = 'delivery-id';

    private const TYPE = 'score';
    private const DELIVERY_EXECUTION_TAO_ID = 'delivery-execution-id';
    private const SCORABLE_ITEM_ID = 'itemId';
    private const ATTEMPT = 1;
    private const SUSPICIOUS = false;

    private ScorableItemScoreCollectionFactory|MockObject $scorableCollectionFactory;
    private MessageBusInterface|MockObject $messageBusMock;
    private ScoringEventsDispatcher|MockObject $scoringEventsDispatcher;
    private MessageFactory|MockObject $messageFactoryMock;
    private DeliveryExecutionRepository|MockObject $deliveryExecutionRepository;
    private DeliveryExecutionStatusUpdater|MockObject $deliveryExecutionStatusUpdaterMock;
    private ScorableItemSubmissionRepository|MockObject $scorableItemSubmissionRepositoryMock;
    private ScorableItemSubmissionCreator|MockObject $scorableItemSubmissionCreatorMock;
    private SendScoresCommandHandler $subject;

    public function setUp(): void
    {
        parent::setUp();

        $this->scorableCollectionFactory = $this->createMock(ScorableItemScoreCollectionFactory::class);
        $this->messageBusMock = $this->createMock(MessageBusInterface::class);
        $this->messageFactoryMock = $this->createMock(MessageFactory::class);
        $this->deliveryExecutionRepository = $this->createMock(DeliveryExecutionRepository::class);
        $this->deliveryExecutionStatusUpdaterMock = $this->createMock(DeliveryExecutionStatusUpdater::class);
        $this->scorableItemSubmissionRepositoryMock = $this->createMock(ScorableItemSubmissionRepository::class);
        $this->scorableItemSubmissionCreatorMock = $this->createMock(ScorableItemSubmissionCreator::class);
        $this->scoringEventsDispatcher = $this->createMock(ScoringEventsDispatcher::class);

        $this->subject = new SendScoresCommandHandler(
            $this->scorableCollectionFactory,
            $this->deliveryExecutionRepository,
            $this->deliveryExecutionStatusUpdaterMock,
            $this->scorableItemSubmissionRepositoryMock,
            $this->scorableItemSubmissionCreatorMock,
            $this->messageFactoryMock,
            $this->scoringEventsDispatcher,
            $this->messageBusMock,
            $this->connectionMock,
            $this->loggerMock
        );
    }

    /**
     * @throws Throwable
     */
    public function testMessageIsHandled(): void
    {
        $this->deliveryExecutionRepository
            ->expects(self::once())
            ->method('findByTaoIdentifier');

        $this->handleMessage();
    }

    /**
     * @throws Throwable
     */
    protected function handleMessage(array $messageArgs = []): void
    {
        if (!count($messageArgs)) {
            $messageArgs = [
                self::TENANT_ID,
                self::SCORER_ID,
                self::TYPE,
                self::DELIVERY_ID,
                self::DELIVERY_EXECUTION_TAO_ID,
                self::ATTEMPT,
                [
                    [
                        'itemId' => self::SCORABLE_ITEM_ID,
                        'outcomeDeclarations' => [],
                    ],
                ],
                self::SUSPICIOUS
            ];
        }

        $message = new SendScoresCommand(...$messageArgs);

        $this->subject->__invoke($message);
    }
}
