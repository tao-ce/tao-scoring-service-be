<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Strategy;

use App\Domain\Collection\ScorableItems;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableItemSubmission;
use App\Repository\ScorableItemRepository;
use App\Repository\ScorableItemSubmissionRepository;
use App\Scoring\Evaluator\ScoresEvaluator;
use App\Scoring\Exception\ScoresEvaluatorException;
use App\Scoring\Exception\ScoringStrategyRunException;
use App\Scoring\Strategy\ThreeBlindScoringStrategy;
use App\Service\ScoringEvent\ScoringEventsDispatcher;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ThreeBlindScoringStrategyTest extends TestCase
{
    public const TENANT_ID = 'tenant_id';
    public const TAO_DELIVERY_EXECUTION_ID = 'tao_delivery_execution_id';
    public const OUTCOME_DECLARATIONS_1 = [
        ['outcomeDeclarationId' => 'SCORE', 'score' => 1],
        ['outcomeDeclarationId' => 'CONTENT', 'score' => 1]
    ];

    public const OUTCOME_DECLARATIONS_2 = [
        ['outcomeDeclarationId' => 'SCORE', 'score' => 1],
        ['outcomeDeclarationId' => 'CONTENT', 'score' => 1]
    ];

    public const SCORER_1 = 'scorer1';
    public const SCORER_2 = 'scorer2';
    private ScoresEvaluator|MockObject $scoresEvaluatorMock;
    private ScorableItemRepository|MockObject $scorableItemRepositoryMock;
    private ScorableItemSubmissionRepository|MockObject $scorableItemSubmissionRepositoryMock;
    private ScoringEventsDispatcher|MockObject $scoringEventsDispatcher;
    private LoggerInterface|MockObject $loggerMock;

    private ThreeBlindScoringStrategy $subject;

    protected function setUp(): void
    {
        $this->scoresEvaluatorMock = $this->createMock(ScoresEvaluator::class);
        $this->scorableItemRepositoryMock = $this->createMock(ScorableItemRepository::class);
        $this->scorableItemSubmissionRepositoryMock = $this->createMock(ScorableItemSubmissionRepository::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->scoringEventsDispatcher = $this->createMock(ScoringEventsDispatcher::class);


        $this->subject = new ThreeBlindScoringStrategy(
            $this->scorableItemSubmissionRepositoryMock,
            $this->scorableItemRepositoryMock,
            $this->scoresEvaluatorMock,
            $this->scoringEventsDispatcher,
            $this->loggerMock
        );
    }
    public function testItRuns(): void
    {
        $scorableItemMock1 = $this->createMock(ScorableItem::class);
        $scorableItemMock1
            ->expects(self::once())
            ->method('setOutcomeDeclarations')
            ->with(self::OUTCOME_DECLARATIONS_1);

        $scorableItemMock1
            ->expects(self::once())
            ->method('setStatus')
            ->with(ScorableItem::STATUS_SCORED);

        $scorableItemMock1
            ->expects(self::atLeastOnce())
            ->method('getId')
            ->willReturn(1);


        $scorableItemMock2 = $this->createMock(ScorableItem::class);
        $scorableItemMock2
            ->expects(self::once())
            ->method('setOutcomeDeclarations')
            ->with(self::OUTCOME_DECLARATIONS_1);

        $scorableItemMock2
            ->expects(self::once())
            ->method('setStatus')
            ->with(ScorableItem::STATUS_SCORED);

        $scorableItemMock2
            ->expects(self::atLeastOnce())
            ->method('getId')
            ->willReturn(2);

        $scorableItemsCollection = new ScorableItems([$scorableItemMock1, $scorableItemMock2]);

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn(self::TAO_DELIVERY_EXECUTION_ID);
        $deliveryExecutionMock->method('getScorableItems')->willReturn($scorableItemsCollection);

        $scorableItemSubmissionMock1 = $this->createMock(ScorableItemSubmission::class);
        $scorableItemSubmissionMock1
            ->expects(self::atLeastOnce())
            ->method('getScorableItem')
            ->willReturn($scorableItemMock1);

        $scorableItemSubmissionMock1
            ->expects(self::once())
            ->method('getOutcomeDeclarations')
            ->willReturn(
                self::OUTCOME_DECLARATIONS_1
            );

        $scorableItemSubmissionMock1
            ->expects(self::atLeastOnce())
            ->method('getScorerId')
            ->willReturn(self::SCORER_1);

        $scorableItemSubmissionMock2 = $this->createMock(ScorableItemSubmission::class);
        $scorableItemSubmissionMock2
            ->expects(self::atLeastOnce())
            ->method('getScorableItem')
            ->willReturn($scorableItemMock2);

        $scorableItemSubmissionMock2
            ->expects(self::once())
            ->method('getOutcomeDeclarations')
            ->willReturn(
                self::OUTCOME_DECLARATIONS_1
            );

        $scorableItemSubmissionMock2
            ->expects(self::atLeastOnce())
            ->method('getScorerId')
            ->willReturn(self::SCORER_1);

        $scorableItemSubmissionMock3 = $this->createMock(ScorableItemSubmission::class);
        $scorableItemSubmissionMock3
            ->expects(self::atLeastOnce())
            ->method('getScorableItem')
            ->willReturn($scorableItemMock1);

        $scorableItemSubmissionMock3
            ->expects(self::atLeastOnce())
            ->method('getScorerId')
            ->willReturn(self::SCORER_2);

        $scorableItemSubmissionMock4 = $this->createMock(ScorableItemSubmission::class);
        $scorableItemSubmissionMock4
            ->expects(self::atLeastOnce())
            ->method('getScorableItem')
            ->willReturn($scorableItemMock2);

        $scorableItemSubmissionMock4
            ->expects(self::atLeastOnce())
            ->method('getScorerId')
            ->willReturn(self::SCORER_2);

        $this->scorableItemSubmissionRepositoryMock
            ->expects(self::once())
            ->method('findAllScorableItemsSubmissions')
            ->willReturn(
                [
                    $scorableItemSubmissionMock1,
                    $scorableItemSubmissionMock2,
                    $scorableItemSubmissionMock3,
                    $scorableItemSubmissionMock4
                ]
            );
        
        $this->scoresEvaluatorMock
            ->expects(self::once())
            ->method('getMatchingScores')
            ->with(
                [
                    self::SCORER_1 => [
                        1 => $scorableItemSubmissionMock1,
                        2 => $scorableItemSubmissionMock2
                    ],
                    self::SCORER_2 => [
                        1 => $scorableItemSubmissionMock3,
                        2 => $scorableItemSubmissionMock4
                    ]
                ]
            )
            ->willReturn([1 => $scorableItemSubmissionMock1, 2 => $scorableItemSubmissionMock2]);

        $this->loggerMock
            ->expects(self::any())
            ->method('debug')
            ->with(
                sprintf(
                    '[T:%s] For DeliveryExecution %s with %s ScorableItems found %s ScorableItemsSubmissions',
                    self::TENANT_ID,
                    self::TAO_DELIVERY_EXECUTION_ID,
                    2,
                    4
                )
            );

        $this->scorableItemRepositoryMock
            ->expects(self::exactly(2))
            ->method('persist');

        $this->scorableItemRepositoryMock
            ->expects(self::once())
            ->method('flush');

        $this->subject->run($deliveryExecutionMock);
    }

    public function testItThrowsExceptionOnNonMatchingScores(): void
    {
        $scorableItemMock1 = $this->createMock(ScorableItem::class);
        $scorableItemMock1
            ->expects(self::never())
            ->method('setOutcomeDeclarations');

        $scorableItemMock1
            ->expects(self::never())
            ->method('setStatus');

        $scorableItemMock1
            ->expects(self::atLeastOnce())
            ->method('getId')
            ->willReturn(1);


        $scorableItemMock2 = $this->createMock(ScorableItem::class);
        $scorableItemMock2
            ->expects(self::never())
            ->method('setOutcomeDeclarations');

        $scorableItemMock2
            ->expects(self::never())
            ->method('setStatus');

        $scorableItemMock2
            ->expects(self::atLeastOnce())
            ->method('getId')
            ->willReturn(2);

        $scorableItemsCollection = new ScorableItems([$scorableItemMock1, $scorableItemMock2]);

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn(self::TAO_DELIVERY_EXECUTION_ID);
        $deliveryExecutionMock->method('getScorableItems')->willReturn($scorableItemsCollection);

        $scorableItemSubmissionMock1 = $this->createMock(ScorableItemSubmission::class);
        $scorableItemSubmissionMock1
            ->expects(self::atLeastOnce())
            ->method('getScorableItem')
            ->willReturn($scorableItemMock1);

        $scorableItemSubmissionMock1
            ->expects(self::atLeastOnce())
            ->method('getScorerId')
            ->willReturn(self::SCORER_1);

        $scorableItemSubmissionMock2 = $this->createMock(ScorableItemSubmission::class);
        $scorableItemSubmissionMock2
            ->expects(self::atLeastOnce())
            ->method('getScorableItem')
            ->willReturn($scorableItemMock2);

        $scorableItemSubmissionMock2
            ->expects(self::atLeastOnce())
            ->method('getScorerId')
            ->willReturn(self::SCORER_1);

        $scorableItemSubmissionMock3 = $this->createMock(ScorableItemSubmission::class);
        $scorableItemSubmissionMock3
            ->expects(self::atLeastOnce())
            ->method('getScorableItem')
            ->willReturn($scorableItemMock1);

        $scorableItemSubmissionMock3
            ->expects(self::atLeastOnce())
            ->method('getScorerId')
            ->willReturn(self::SCORER_2);

        $scorableItemSubmissionMock4 = $this->createMock(ScorableItemSubmission::class);
        $scorableItemSubmissionMock4
            ->expects(self::atLeastOnce())
            ->method('getScorableItem')
            ->willReturn($scorableItemMock2);

        $scorableItemSubmissionMock4
            ->expects(self::atLeastOnce())
            ->method('getScorerId')
            ->willReturn(self::SCORER_2);

        $this->scorableItemSubmissionRepositoryMock
            ->expects(self::once())
            ->method('findAllScorableItemsSubmissions')
            ->willReturn(
                [
                    $scorableItemSubmissionMock1,
                    $scorableItemSubmissionMock2,
                    $scorableItemSubmissionMock3,
                    $scorableItemSubmissionMock4
                ]
            );

        $this->scoresEvaluatorMock
            ->expects(self::once())
            ->method('getMatchingScores')
            ->with(
                [
                    self::SCORER_1 => [
                        1 => $scorableItemSubmissionMock1,
                        2 => $scorableItemSubmissionMock2
                    ],
                    self::SCORER_2 => [
                        1 => $scorableItemSubmissionMock3,
                        2 => $scorableItemSubmissionMock4
                    ]
                ]
            )
            ->willThrowException(ScoresEvaluatorException::noMatchingScoresFound([self::SCORER_1, self::SCORER_2]));

        $this->loggerMock
            ->expects(self::any())
            ->method('debug')
            ->withConsecutive(
                [sprintf(
                    '[T:%s] For DeliveryExecution %s with %s ScorableItems found %s ScorableItemsSubmissions',
                    self::TENANT_ID,
                    self::TAO_DELIVERY_EXECUTION_ID,
                    2,
                    4
                )],
                [sprintf(
                    '[T:%s] Scores evaluation was negative for DeliveryExecution %s: %s',
                    self::TENANT_ID,
                    self::TAO_DELIVERY_EXECUTION_ID,
                    sprintf(
                        'No matching scores found for scorers: [%s]',
                        implode(',', [self::SCORER_1, self::SCORER_2]),
                    )
                )]
            );

        $this->scorableItemRepositoryMock
            ->expects(self::never())
            ->method('persist');

        $this->scorableItemRepositoryMock
            ->expects(self::never())
            ->method('flush');

        self::expectException(ScoringStrategyRunException::class);
        self::expectExceptionMessage(ScoringStrategyRunException::fromScoresEvaluationFailed()->getMessage());

        $this->subject->run($deliveryExecutionMock);
    }
}
