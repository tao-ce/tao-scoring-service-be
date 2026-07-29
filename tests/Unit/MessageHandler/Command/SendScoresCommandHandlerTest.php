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
use App\Repository\ScorableElementSubmissionRepository;
use App\Scoring\Factory\ScorableItemScoreCollectionFactory;
use App\Scoring\Factory\ScorableTestScoreCollectionFactory;
use App\Service\DeliveryExecution\DeliveryExecutionStatusUpdater;
use App\Service\Submission\ScorableElementSubmissionCreator;
use App\Service\ScoringEvent\ScoringEventsDispatcher;
use App\Tests\Unit\MessageHandler\AbstractMessageHandlerTest;
use Carbon\Carbon;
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
    private const NOT_ENOUGH_BASIS = false;
    private const APPEAL = false;
    private const IS_MANUAL_SCORE = false;

    private ScorableItemScoreCollectionFactory|MockObject $scorableItemScoreCollectionFactory;
    private ScorableTestScoreCollectionFactory|MockObject $scorableTestScoreCollectionFactory;
    private MessageBusInterface|MockObject $messageBusMock;
    private ScoringEventsDispatcher|MockObject $scoringEventsDispatcher;
    private MessageFactory|MockObject $messageFactoryMock;
    private DeliveryExecutionRepository|MockObject $deliveryExecutionRepository;
    private DeliveryExecutionStatusUpdater|MockObject $deliveryExecutionStatusUpdaterMock;
    private ScorableElementSubmissionRepository|MockObject $scorableElementSubmissionRepositoryMock;
    private ScorableElementSubmissionCreator|MockObject $scorableElementSubmissionCreatorMock;
    private SendScoresCommandHandler $subject;

    public function setUp(): void
    {
        parent::setUp();

        $this->scorableItemScoreCollectionFactory = $this->createMock(ScorableItemScoreCollectionFactory::class);
        $this->scorableTestScoreCollectionFactory = $this->createMock(ScorableTestScoreCollectionFactory::class);

        $this->messageBusMock = $this->createMock(MessageBusInterface::class);
        $this->messageFactoryMock = $this->createMock(MessageFactory::class);
        $this->deliveryExecutionRepository = $this->createMock(DeliveryExecutionRepository::class);
        $this->deliveryExecutionStatusUpdaterMock = $this->createMock(DeliveryExecutionStatusUpdater::class);
        $this->scorableElementSubmissionRepositoryMock = $this->createMock(ScorableElementSubmissionRepository::class);
        $this->scorableElementSubmissionCreatorMock = $this->createMock(ScorableElementSubmissionCreator::class);
        $this->scoringEventsDispatcher = $this->createMock(ScoringEventsDispatcher::class);

        $this->subject = new SendScoresCommandHandler(
            $this->scorableItemScoreCollectionFactory,
            $this->scorableTestScoreCollectionFactory,
            $this->deliveryExecutionRepository,
            $this->deliveryExecutionStatusUpdaterMock,
            $this->scorableElementSubmissionRepositoryMock,
            $this->scorableElementSubmissionCreatorMock,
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
                Carbon::createFromFormat('Y-m-d\TH:i:s', '2024-01-01T00:00:00'),
                self::IS_MANUAL_SCORE,
                self::SUSPICIOUS,
                self::NOT_ENOUGH_BASIS,
                self::APPEAL,
            ];
        }

        $message = new SendScoresCommand(...$messageArgs);

        $this->subject->__invoke($message);
    }
}
