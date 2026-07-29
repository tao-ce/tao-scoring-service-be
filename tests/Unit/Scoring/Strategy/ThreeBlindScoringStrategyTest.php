<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Strategy;

use App\Domain\Collection\ScorableElementSubmissionCollection;
use App\Domain\Collection\ScorableItems;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableElementSubmission;
use App\Domain\Entity\ScorableItem;
use App\Repository\ScorableElementSubmissionRepository;
use App\Scoring\Evaluator\GradeAchievedEvaluator;
use App\Scoring\Evaluator\NotEnoughBasisForAssessmentEvaluator;
use App\Scoring\Exception\ScoringStrategyRunException;
use App\Scoring\Factory\LowestGradeAchievedCollectionFactory;
use App\Scoring\Merger\LowestGradeAchievedMerger;
use App\Scoring\Model\LowestGradeAchieved;
use App\Scoring\Model\LowestGradeAchievedCollection;
use App\Scoring\Strategy\ThreeBlindScoringStrategy;
use App\Service\ScoringEvent\ScoringEventsDispatcher;
use Doctrine\ORM\EntityManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ThreeBlindScoringStrategyTest extends TestCase
{
    public const TENANT_ID = 'tenant_id';
    public const TAO_DELIVERY_EXECUTION_ID = 'tao_delivery_execution_id';
    public const LOWEST_GRADE_ACHIEVED_1 = 1;
    public const LOWEST_GRADE_ACHIEVED_2 = 2;

    public const LOWEST_SCORES_EVALUATED = [
        'SCORE' => 1,
        'CONTENT' => 1
    ];

    public const LOWEST_SCORES_1 = [
        'SCORE' => 1,
        'CONTENT' => 2
    ];

    public const LOWEST_SCORES_2 = [
        'SCORE' => 2,
        'CONTENT' => 1
    ];

    public const LOWEST_SCORES_3 = [
        'SCORE' => 2,
        'CONTENT' => 2
    ];

    public const OUTCOME_DECLARATIONS_MAP = [
        ['outcomeDeclarationId' => 'SCORE', 'score' => 1],
        ['outcomeDeclarationId' => 'CONTENT', 'score' => 1]
    ];

    public const SCORER_1 = 'scorer1';
    public const SCORER_2 = 'scorer2';
    private GradeAchievedEvaluator|MockObject $gradeAchievedEvaluatorMock;
    private NotEnoughBasisForAssessmentEvaluator|MockObject $notEnoughBasisEvaluatorMock;
    private LowestGradeAchievedCollectionFactory|MockObject $lowestGradeAchievedCollectionFactoryMock;
    private LowestGradeAchievedMerger|MockObject $lowestGradeAchievedMergerMock;
    private ScorableElementSubmissionRepository|MockObject $scorableElementSubmissionRepositoryMock;
    private ScoringEventsDispatcher|MockObject $scoringEventsDispatcher;
    private LoggerInterface|MockObject $loggerMock;
    private EntityManager|MockObject $entityManagerMock;
    private ThreeBlindScoringStrategy $subject;

    protected function setUp(): void
    {
        $this->gradeAchievedEvaluatorMock = $this->createMock(GradeAchievedEvaluator::class);
        $this->notEnoughBasisEvaluatorMock = $this->createMock(NotEnoughBasisForAssessmentEvaluator::class);
        $this->lowestGradeAchievedCollectionFactoryMock = $this->createMock(LowestGradeAchievedCollectionFactory::class);
        $this->lowestGradeAchievedMergerMock = $this->createMock(LowestGradeAchievedMerger::class);
        $this->scorableElementSubmissionRepositoryMock = $this->createMock(ScorableElementSubmissionRepository::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->scoringEventsDispatcher = $this->createMock(ScoringEventsDispatcher::class);
        $this->entityManagerMock = $this->createMock(EntityManager::class);

        $this->subject = new ThreeBlindScoringStrategy(
            $this->lowestGradeAchievedCollectionFactoryMock,
            $this->notEnoughBasisEvaluatorMock,
            $this->gradeAchievedEvaluatorMock,
            $this->lowestGradeAchievedMergerMock,
            $this->scorableElementSubmissionRepositoryMock,
            $this->entityManagerMock,
            $this->scoringEventsDispatcher,
            $this->loggerMock
        );
    }
    public function testMatchingScores(): void
    {
        [$scorableItemMock1, $scorableItemMock2] = $this->getItemsForMatchingScores();

        $scorableItemsCollection = new ScorableItems([$scorableItemMock1, $scorableItemMock2]);

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn(self::TAO_DELIVERY_EXECUTION_ID);
        $deliveryExecutionMock->method('getScorableItems')->willReturn($scorableItemsCollection);

        $scorableItemsSubmissionsCollection = $this->getSubmissions($scorableItemMock1, $scorableItemMock2);

        $this->scorableElementSubmissionRepositoryMock
            ->expects(self::once())
            ->method('findAllScorableItemsSubmissions')
            ->willReturn($scorableItemsSubmissionsCollection);

        $lowestGradeAchievedArray = $this->getLowestGradeAchievedElementsForMatchingScores();

        $lowestGradeAchievedCollectionMock = $this->createMock(LowestGradeAchievedCollection::class);
        $lowestGradeAchievedCollectionMock->method('count')->willReturn(2);
        $lowestGradeAchievedCollectionMock->method('toArray')->willReturn($lowestGradeAchievedArray);

        $this->lowestGradeAchievedCollectionFactoryMock
            ->expects(self::exactly(1))
            ->method('createReducedCollectionFromScorableElementsSubmissions')
            ->with($scorableItemsSubmissionsCollection)
            ->willReturn($lowestGradeAchievedCollectionMock);
        
        $this->notEnoughBasisEvaluatorMock
            ->expects(self::once())
            ->method('evaluate')
            ->with($lowestGradeAchievedArray)
            ->willReturn(null);

        $this->gradeAchievedEvaluatorMock
            ->expects(self::once())
            ->method('evaluate')
            ->with($lowestGradeAchievedArray)
            ->willReturn([$lowestGradeAchievedArray[self::SCORER_1], $lowestGradeAchievedArray[self::SCORER_2]]);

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

        $evaluatedLowestGradeAchieved = $this->createMock(LowestGradeAchieved::class);
        $evaluatedLowestGradeAchieved->method('getIsNotEnoughBasisForAssessment')->willReturn(false);
        $evaluatedLowestGradeAchieved->method('getIsSuspicious')->willReturn(false);
        $evaluatedLowestGradeAchieved->method('getGradeAchieved')->willReturn(self::LOWEST_GRADE_ACHIEVED_1);
        $evaluatedLowestGradeAchieved->method('getLowestScores')->willReturn(self::LOWEST_SCORES_EVALUATED);
        $evaluatedLowestGradeAchieved->method('toOutcomeDeclarationMap')->willReturn(self::OUTCOME_DECLARATIONS_MAP);

        $this->lowestGradeAchievedMergerMock
            ->expects(self::once())
            ->method('merge')
            ->with($lowestGradeAchievedArray[self::SCORER_1], $lowestGradeAchievedArray[self::SCORER_2])
            ->willReturn($evaluatedLowestGradeAchieved);

        $this->entityManagerMock
            ->expects(self::exactly(2))
            ->method('persist');

        $this->entityManagerMock
            ->expects(self::once())
            ->method('flush');

        $this->subject->run($deliveryExecutionMock);
    }

    public function testNotMatchingScores(): void
    {
        [$scorableItemMock1, $scorableItemMock2] = $this->getItemsForNotMatchingScores();

        $scorableItemsCollection = new ScorableItems([$scorableItemMock1, $scorableItemMock2]);

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn(self::TAO_DELIVERY_EXECUTION_ID);
        $deliveryExecutionMock->method('getScorableItems')->willReturn($scorableItemsCollection);

        $scorableItemsSubmissionsCollection = $this->getSubmissions($scorableItemMock1, $scorableItemMock2);

        $this->scorableElementSubmissionRepositoryMock
            ->expects(self::once())
            ->method('findAllScorableItemsSubmissions')
            ->willReturn($scorableItemsSubmissionsCollection);

        $lowestGradeAchievedArray = $this->getLowestGradeAchievedElementsForNotMatchingScores();

        $lowestGradeAchievedCollectionMock = $this->createMock(LowestGradeAchievedCollection::class);
        $lowestGradeAchievedCollectionMock->method('count')->willReturn(2);
        $lowestGradeAchievedCollectionMock->method('toArray')->willReturn($lowestGradeAchievedArray);

        $this->lowestGradeAchievedCollectionFactoryMock
            ->expects(self::exactly(1))
            ->method('createReducedCollectionFromScorableElementsSubmissions')
            ->with($scorableItemsSubmissionsCollection)
            ->willReturn($lowestGradeAchievedCollectionMock);

        $this->notEnoughBasisEvaluatorMock
            ->expects(self::once())
            ->method('evaluate')
            ->with($lowestGradeAchievedArray)
            ->willReturn(null);

        $this->gradeAchievedEvaluatorMock
            ->expects(self::once())
            ->method('evaluate')
            ->with($lowestGradeAchievedArray)
            ->willReturn(null);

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
                    '[T:%s] Scores evaluation was negative for DeliveryExecution %s',
                    self::TENANT_ID,
                    self::TAO_DELIVERY_EXECUTION_ID
                )]
            );


        $this->entityManagerMock
            ->expects(self::never())
            ->method('persist');

        $this->entityManagerMock
            ->expects(self::never())
            ->method('flush');

        self::expectException(ScoringStrategyRunException::class);
        self::expectExceptionMessage(ScoringStrategyRunException::fromScoresEvaluationFailed()->getMessage());

        $this->subject->run($deliveryExecutionMock);
    }
    public function getItemsForMatchingScores(): array
    {
        $scorableItemMock1 = $this->createMock(ScorableItem::class);
        $scorableItemMock1
            ->expects(self::once())
            ->method('setOutcomeDeclarations')
            ->with(self::OUTCOME_DECLARATIONS_MAP);

        $scorableItemMock1
            ->expects(self::once())
            ->method('setStatusScored');


        $scorableItemMock2 = $this->createMock(ScorableItem::class);
        $scorableItemMock2
            ->expects(self::once())
            ->method('setOutcomeDeclarations')
            ->with(self::OUTCOME_DECLARATIONS_MAP);

        $scorableItemMock2
            ->expects(self::once())
            ->method('setStatusScored');

        return [$scorableItemMock1, $scorableItemMock2];
    }

    public function getLowestGradeAchievedElementsForMatchingScores(): array
    {
        $lowestGradeAchievedMock1 = $this->createMock(LowestGradeAchieved::class);
        $lowestGradeAchievedMock1->method('getIsNotEnoughBasisForAssessment')->willReturn(false);
        $lowestGradeAchievedMock1->method('getIsSuspicious')->willReturn(false);
        $lowestGradeAchievedMock1->method('getGradeAchieved')->willReturn(self::LOWEST_GRADE_ACHIEVED_1);
        $lowestGradeAchievedMock1->method('getLowestScores')->willReturn(self::LOWEST_SCORES_1);

        $lowestGradeAchievedMock2 = $this->createMock(LowestGradeAchieved::class);
        $lowestGradeAchievedMock2->method('getIsNotEnoughBasisForAssessment')->willReturn(false);
        $lowestGradeAchievedMock2->method('getIsSuspicious')->willReturn(false);
        $lowestGradeAchievedMock2->method('getGradeAchieved')->willReturn(self::LOWEST_GRADE_ACHIEVED_1);
        $lowestGradeAchievedMock2->method('getLowestScores')->willReturn(self::LOWEST_SCORES_2);

        return [self::SCORER_1 => $lowestGradeAchievedMock1, self::SCORER_2 => $lowestGradeAchievedMock2];
    }

    public function getItemsForNotMatchingScores(): array
    {
        $scorableItemMock1 = $this->createMock(ScorableItem::class);
        $scorableItemMock1
            ->expects(self::never())
            ->method('setOutcomeDeclarations');

        $scorableItemMock1
            ->expects(self::never())
            ->method('setStatusScored');


        $scorableItemMock2 = $this->createMock(ScorableItem::class);
        $scorableItemMock2
            ->expects(self::never())
            ->method('setOutcomeDeclarations');

        $scorableItemMock2
            ->expects(self::never())
            ->method('setStatusScored');

        return [$scorableItemMock1, $scorableItemMock2];
    }

    public function getLowestGradeAchievedElementsForNotMatchingScores(): array
    {
        $lowestGradeAchievedMock1 = $this->createMock(LowestGradeAchieved::class);
        $lowestGradeAchievedMock1->method('getIsNotEnoughBasisForAssessment')->willReturn(false);
        $lowestGradeAchievedMock1->method('getIsSuspicious')->willReturn(false);
        $lowestGradeAchievedMock1->method('getGradeAchieved')->willReturn(self::LOWEST_GRADE_ACHIEVED_1);
        $lowestGradeAchievedMock1->method('getLowestScores')->willReturn(self::LOWEST_SCORES_1);

        $lowestGradeAchievedMock2 = $this->createMock(LowestGradeAchieved::class);
        $lowestGradeAchievedMock2->method('getIsNotEnoughBasisForAssessment')->willReturn(false);
        $lowestGradeAchievedMock2->method('getIsSuspicious')->willReturn(false);
        $lowestGradeAchievedMock2->method('getGradeAchieved')->willReturn(self::LOWEST_GRADE_ACHIEVED_2);
        $lowestGradeAchievedMock2->method('getLowestScores')->willReturn(self::LOWEST_SCORES_3);

        return [self::SCORER_1 => $lowestGradeAchievedMock1, self::SCORER_2 => $lowestGradeAchievedMock2];
    }

    public function getSubmissions(
        ScorableItem $scorableItemMock1,
        ScorableItem $scorableItemMock2
    ): ScorableElementSubmissionCollection|MockObject
    {
        $scorableItemSubmissionMock1 = $this->createMock(ScorableElementSubmission::class);
        $scorableItemSubmissionMock1->method('getScorableElementId')->willReturn(1);

        $scorableItemSubmissionMock2 = $this->createMock(ScorableElementSubmission::class);
        $scorableItemSubmissionMock2->method('getScorableElementId')->willReturn(2);

        $scorableItemSubmissionMock3 = $this->createMock(ScorableElementSubmission::class);
        $scorableItemSubmissionMock3->method('getScorableElementId')->willReturn(1);

        $scorableItemSubmissionMock4 = $this->createMock(ScorableElementSubmission::class);
        $scorableItemSubmissionMock4->method('getScorableElementId')->willReturn(2);

        $scorableElementSubmissionsCollectionMock = $this->createMock(ScorableElementSubmissionCollection::class);
        $scorableElementSubmissionsCollectionMock->method('count')->willReturn(4);
        $scorableElementSubmissionsCollectionMock->method('toArray')->willReturn(
            [
                $scorableItemSubmissionMock1,
                $scorableItemSubmissionMock2,
                $scorableItemSubmissionMock3,
                $scorableItemSubmissionMock4
            ]
        );

        $scorableElementSubmissionsCollectionMock->method('getScorableElements')->willReturn(
            [$scorableItemMock1, $scorableItemMock2]
        );

        return $scorableElementSubmissionsCollectionMock;
    }
}
