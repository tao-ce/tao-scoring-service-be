<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Strategy;

use App\Domain\Collection\ScorableElementSubmissionCollection;
use App\Domain\Entity\AbstractScorableElement;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\ValueObject\ScoringStrategy;
use App\Domain\ValueObject\TaskType;
use App\Repository\ScorableElementSubmissionRepository;
use App\Scoring\Evaluator\GradeAchievedEvaluator;
use App\Scoring\Evaluator\NotEnoughBasisForAssessmentEvaluator;
use App\Scoring\Exception\NotEnoughBasisForAssessmentException;
use App\Scoring\Exception\ScoringStrategyRunException;
use App\Scoring\Factory\LowestGradeAchievedCollectionFactory;
use App\Scoring\Merger\LowestGradeAchievedMerger;
use App\Scoring\Model\LowestGradeAchieved;
use App\Service\ScoringEvent\ScoringEventsDispatcher;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Psr\Log\LoggerInterface;


class ThreeBlindScoringStrategy extends AbstractScoringStrategy
{
    private const FIRST_EVALUATION_REQUIRED_SCORES = 2;
    private const SECOND_EVALUATION_REQUIRED_SCORES = 3;
    private const SUPPORTED_TASK_TYPE = TaskType::TYPE_SCORING;

    public function __construct(
        private readonly LowestGradeAchievedCollectionFactory $lowestGradeAchievedCollectionFactory,
        private readonly NotEnoughBasisForAssessmentEvaluator $notEnoughBasisForAssessmentEvaluator,
        private readonly GradeAchievedEvaluator $gradeAchievedEvaluator,
        private readonly LowestGradeAchievedMerger $lowestGradeAchievedMerger,
        ScorableElementSubmissionRepository $scorableElementSubmissionRepository,
        EntityManagerInterface $entityManager,
        ScoringEventsDispatcher $scoringEventsDispatcher,
        LoggerInterface $logger,
    )
    {
        parent::__construct($scorableElementSubmissionRepository, $entityManager, $scoringEventsDispatcher, $logger);
    }

    public function getName(): string
    {
        return ScoringStrategy::STRATEGY_3_BLIND;
    }

    /**
     * @throws ORMException
     * @throws ScoringStrategyRunException
     */
    public function run(DeliveryExecution $deliveryExecution): void
    {
        $scorableElementSubmissionsCollection = $this->getScorableElementSubmissionsForDeliveryExecution($deliveryExecution);
        $lowestGradeAchievedCollection = $this->lowestGradeAchievedCollectionFactory
            ->createReducedCollectionFromScorableElementsSubmissions($scorableElementSubmissionsCollection);

        $providedScoresCount = $lowestGradeAchievedCollection->count();

        if ($providedScoresCount < self::FIRST_EVALUATION_REQUIRED_SCORES) {
            $this->notEnoughScoresForEvaluation($deliveryExecution);
        } elseif ($providedScoresCount > self::SECOND_EVALUATION_REQUIRED_SCORES) {
            $this->tooManyScoresForEvaluation($deliveryExecution);
        }

        try {

            $this->notEnoughBasisForAssessmentEvaluator->evaluate($lowestGradeAchievedCollection->toArray());
            $evaluated = $this->gradeAchievedEvaluator->evaluate($lowestGradeAchievedCollection->toArray());

            if (null === $evaluated) {
                $this->evaluationFailed($deliveryExecution, $providedScoresCount);
            }

            [$evaluatedFrom, $evaluatedTo] = $evaluated;
            $finalEvaluated = $this->lowestGradeAchievedMerger->merge($evaluatedFrom, $evaluatedTo);

            $this->scoreScorableElements(
                $finalEvaluated,
                $scorableElementSubmissionsCollection,
                $deliveryExecution->isAppeal()
            );

            $this->scoringEventsDispatcher->dispatchScoringStrategySuccessful($deliveryExecution);
        }
        catch (NotEnoughBasisForAssessmentException $e) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Scores evaluation for DeliveryExecution %s returned NotEnoughBasisForAssessment',
                    $deliveryExecution->getTenantId(),
                    $deliveryExecution->getTaoIdentifier()
                )
            );

            $this->scoringEventsDispatcher->dispatchNotEnoughBasisForAssessment($deliveryExecution);

            throw ScoringStrategyRunException::fromNotEnoughBasisForAssessment($e);
        }
    }

    private function getScorableElementSubmissionsForDeliveryExecution(DeliveryExecution $deliveryExecution): ScorableElementSubmissionCollection
    {
        if ($deliveryExecution->isTestLevelScorable()) {
            return $this->getScorableTestSubmissionsForDeliveryExecution($deliveryExecution);
        }

        return $this->getScorableItemSubmissionsForDeliveryExecution($deliveryExecution);
    }

    private function getScorableItemSubmissionsForDeliveryExecution(DeliveryExecution $deliveryExecution): ScorableElementSubmissionCollection
    {
        $scorableItemsSubmissionsCollection =  $this->scorableElementSubmissionRepository
            ->findAllScorableItemsSubmissions(
                $deliveryExecution->getScorableItems(),
                TaskType::fromString(self::SUPPORTED_TASK_TYPE),
                $deliveryExecution->isAppeal(),
            );

        $this->logger->debug(
            sprintf(
                '[T:%s] For DeliveryExecution %s with %s ScorableItems found %s ScorableItemsSubmissions',
                $deliveryExecution->getTenantId(),
                $deliveryExecution->getTaoIdentifier(),
                $deliveryExecution->getScorableItems()->count(),
                $scorableItemsSubmissionsCollection->count(),
            )
        );

        return $scorableItemsSubmissionsCollection;
    }

    private function getScorableTestSubmissionsForDeliveryExecution(DeliveryExecution $deliveryExecution): ScorableElementSubmissionCollection
    {
        $scorableTestSubmissionsCollection =  $this->scorableElementSubmissionRepository
            ->findAllScorableTestSubmissions(
                $deliveryExecution->getScorableTest(),
                TaskType::fromString(self::SUPPORTED_TASK_TYPE),
                $deliveryExecution->isAppeal(),
            );

        $this->logger->debug(
            sprintf(
                '[T:%s] For DeliveryExecution %s with ScorableTest `%s` found %s ScorableTestSubmissions',
                $deliveryExecution->getTenantId(),
                $deliveryExecution->getTaoIdentifier(),
                $deliveryExecution->getScorableTest()->getTestIdentifier(),
                $scorableTestSubmissionsCollection->count(),
            )
        );

        return $scorableTestSubmissionsCollection;
    }

    /**
     * @throws ScoringStrategyRunException
     */
    private function evaluationFailed(DeliveryExecution $deliveryExecution, int $providedScoresCount): void
    {
        $this->logger->debug(
            sprintf(
                '[T:%s] Scores evaluation was negative for DeliveryExecution %s',
                $deliveryExecution->getTenantId(),
                $deliveryExecution->getTaoIdentifier()
            )
        );

        switch($providedScoresCount) {
            case $providedScoresCount === self::FIRST_EVALUATION_REQUIRED_SCORES:
                $this->scoringEventsDispatcher->dispatchScorerRequired($deliveryExecution);
                break;
            case $providedScoresCount === self::SECOND_EVALUATION_REQUIRED_SCORES:
                $this->scoringEventsDispatcher->dispatchReviewerRequired($deliveryExecution);
                break;
        }

        throw ScoringStrategyRunException::fromScoresEvaluationFailed();
    }

    protected function scoreScorableElements(
        LowestGradeAchieved $lowestGradeAchieved,
        ScorableElementSubmissionCollection $scorableElementsSubmissions,
        bool $isAppeal = false
    ): void
    {
        $scorableElements = $scorableElementsSubmissions->getScorableElements();
        $outcomeDeclarations = $lowestGradeAchieved->toOutcomeDeclarationMap();

        /** @var AbstractScorableElement $scorableElement */
        foreach ($scorableElements as $scorableElement) {
            if ($isAppeal) {
                $scorableElement->setAppealOutcomeDeclarations($outcomeDeclarations);
                $scorableElement->setStatusAppealScored();
            } else {
                $scorableElement->setOutcomeDeclarations($outcomeDeclarations);
                $scorableElement->setStatusScored();
            }

            $this->entityManager->persist($scorableElement);
        }

        $this->entityManager->flush();
    }
}
