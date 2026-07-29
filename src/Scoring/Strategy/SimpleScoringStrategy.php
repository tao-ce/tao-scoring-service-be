<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Strategy;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableElementSubmission;
use App\Domain\ValueObject\ScoringStrategy;
use App\Scoring\Exception\NotEnoughBasisForAssessmentException;
use App\Scoring\Exception\ScoringStrategyRunException;
use Doctrine\ORM\Exception\ORMException;

class SimpleScoringStrategy extends AbstractScoringStrategy
{
    public function getName(): string
    {
        return ScoringStrategy::STRATEGY_SIMPLE;
    }

    /**
     * @throws ORMException
     * @throws ScoringStrategyRunException
     */
    public function run(DeliveryExecution $deliveryExecution): void
    {
        try {
            $scorableElementSubmissions = $deliveryExecution->isTestLevelScorable() ?
                $this->getScorableTestSubmissionForDeliveryExecution($deliveryExecution) :
                $this->getScorableItemsSubmissionsForDeliveryExecution($deliveryExecution);

            /** @var ScorableElementSubmission $firstSubmission */
            $firstSubmission = $scorableElementSubmissions[0];
            $isAdministrative = $firstSubmission->isAdministrative();

            $this->validateNotEnoughBasisForAssessment($scorableElementSubmissions);
            $this->scoreScorableElements($scorableElementSubmissions);

            $this->scoringEventsDispatcher->dispatchScoringStrategySuccessful($deliveryExecution, $isAdministrative);

        } catch (NotEnoughBasisForAssessmentException $e) {

            $this->logger->debug(
                sprintf(
                    '[T:%s] Scores evaluation for DeliveryExecution %s returned NotEnoughBasisForAssessment',
                    $deliveryExecution->getTenantId(),
                    $deliveryExecution->getTaoIdentifier()
                )
            );



            $this->scoringEventsDispatcher->dispatchNotEnoughBasisForAssessment(
                $deliveryExecution,
                $isAdministrative,
                $firstSubmission->getNotEnoughBasisForAssessmentNote() ?? ''
            );

            throw ScoringStrategyRunException::fromNotEnoughBasisForAssessment($e);
        }
    }

    private function getScorableItemsSubmissionsForDeliveryExecution(DeliveryExecution $deliveryExecution): array
    {
        $scorableItemsSubmissions = $this->scorableElementSubmissionRepository
            ->findNewestScorableItemsSubmissions($deliveryExecution->getScorableItems(), $deliveryExecution->isAppeal());

        $this->logger->debug(
            sprintf(
                '[T:%s] For DeliveryExecution %s with %s ScorableItems found %s ScorableElementSubmissions',
                $deliveryExecution->getTenantId(),
                $deliveryExecution->getTaoIdentifier(),
                $deliveryExecution->getScorableItems()->count(),
                count($scorableItemsSubmissions)
            )
        );

        return $scorableItemsSubmissions;
    }

    private function getScorableTestSubmissionForDeliveryExecution(DeliveryExecution $deliveryExecution): array
    {
        $scorableTestSubmission =  $this->scorableElementSubmissionRepository
            ->findNewestScorableTestSubmission($deliveryExecution->getScorableTest(), $deliveryExecution->isAppeal());

        $this->logger->debug(
            sprintf(
                '[T:%s] For DeliveryExecution %s with ScorableTest %s found ScorableElementSubmission',
                $deliveryExecution->getTenantId(),
                $deliveryExecution->getTaoIdentifier(),
                $deliveryExecution->getScorableTest()->getTestIdentifier()
            )
        );

        return [$scorableTestSubmission];
    }

    private function validateNotEnoughBasisForAssessment(array $scorableElementSubmissions): void
    {
        foreach ($scorableElementSubmissions as $scorableElementSubmission) {
            if ($scorableElementSubmission->hasNotEnoughBasisForAssessment()) {
                throw NotEnoughBasisForAssessmentException::fromIsNotEnoughBasisForAssessment();
            }
        }
    }

    protected function scoreScorableElements(array $scorableElementsSubmissions): void
    {
        /** @var ScorableElementSubmission $scorableElementSubmission */
        foreach ($scorableElementsSubmissions as $scorableElementSubmission) {
            $scorableElement = $scorableElementSubmission->getScorableElement();

            if ($scorableElementSubmission->isAppeal()) {
                $scorableElement->setStatusAppealScored();
                $scorableElement->setAppealOutcomeDeclarations($scorableElementSubmission->getOutcomeDeclarations());
            } else {
                $scorableElement->setStatusScored();
                $scorableElement->setOutcomeDeclarations($scorableElementSubmission->getOutcomeDeclarations());
            }

            $this->entityManager->persist($scorableElement);
        }

        $this->entityManager->flush();
    }
}
