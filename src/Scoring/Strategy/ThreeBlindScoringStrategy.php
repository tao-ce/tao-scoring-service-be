<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Strategy;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\ValueObject\ScoringStrategy;
use App\Domain\ValueObject\TaskType;
use App\Scoring\Exception\ScoresEvaluatorException;
use App\Scoring\Exception\ScoringStrategyRunException;
use Doctrine\ORM\Exception\ORMException;


class ThreeBlindScoringStrategy extends AbstractScoringStrategy
{
    private const FIRST_EVALUATION_REQUIRED_SCORES = 2;
    private const SECOND_EVALUATION_REQUIRED_SCORES = 3;
    private const SUPPORTED_TASK_TYPE = TaskType::TYPE_SCORING;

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
        $scorableItemsSubmissions = $this->getScorableItemsSubmissionsForDeliveryExecution($deliveryExecution);
        $groupedScorableItemSubmissions = $this->groupScorableItemSubmissionsByScorer($scorableItemsSubmissions);

        $providedScoresCount = count(array_keys($groupedScorableItemSubmissions));

        switch($providedScoresCount) {
             case $providedScoresCount < self::FIRST_EVALUATION_REQUIRED_SCORES:
                $this->notEnoughScoresForEvaluation($deliveryExecution);
            case $providedScoresCount > self::SECOND_EVALUATION_REQUIRED_SCORES:
                $this->tooManyScoresForEvaluation($deliveryExecution);
        };

        try {
            $evaluatedScores = $this->scoresEvaluator->getMatchingScores($groupedScorableItemSubmissions);
            $this->scoreScorableItems($evaluatedScores);
        }
        catch(ScoresEvaluatorException $exception) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Scores evaluation was negative for DeliveryExecution %s: %s',
                    $deliveryExecution->getTenantId(),
                    $deliveryExecution->getTaoIdentifier(),
                    $exception->getMessage()
                )
            );

            $this->evaluationFailed($deliveryExecution, $providedScoresCount);

            throw ScoringStrategyRunException::fromScoresEvaluationFailed();
        }
    }

    private function getScorableItemsSubmissionsForDeliveryExecution(DeliveryExecution $deliveryExecution): array
    {
        $scorableItemsSubmissions =  $this->scorableItemSubmissionRepository
            ->findAllScorableItemsSubmissions(
                $deliveryExecution->getScorableItems(),
                TaskType::fromString(self::SUPPORTED_TASK_TYPE)
            );

        $this->logger->debug(
            sprintf(
                '[T:%s] For DeliveryExecution %s with %s ScorableItems found %s ScorableItemsSubmissions',
                $deliveryExecution->getTenantId(),
                $deliveryExecution->getTaoIdentifier(),
                $deliveryExecution->getScorableItems()->count(),
                count($scorableItemsSubmissions)
            )
        );

        return $scorableItemsSubmissions;
    }

    private function evaluationFailed(DeliveryExecution $deliveryExecution, int $providedScoresCount): void
    {
        switch($providedScoresCount) {
            case $providedScoresCount === self::FIRST_EVALUATION_REQUIRED_SCORES:
                $this->scoringEventsDispatcher->dispatchScorerRequired($deliveryExecution);
                break;
            case $providedScoresCount === self::SECOND_EVALUATION_REQUIRED_SCORES:
                $this->scoringEventsDispatcher->dispatchReviewerRequired($deliveryExecution);
                break;
        }
    }
}
