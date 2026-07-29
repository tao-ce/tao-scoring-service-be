<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Updater;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableElementSubmission;
use App\Qti\AssessmentResult\AssessmentResultInterface;
use App\Qti\AssessmentResult\Component\AssessmentResultComponentNavigator;
use App\Qti\AssessmentResult\Update\Exception\UpdateAssessmentResultException;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Update\Model\ItemResultUpdate;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use qtism\data\results\ItemResult;

class AssessmentResultItemLevelUpdater
{
    private const ITEM_TOTAL_SCORE_VARIABLE_ID = 'SCORE';

    private AssessmentResultComponentNavigator $resultNavigator;
    private AssessmentResultOutcomeVariableUpdater $outcomeVariableUpdater;

    public function __construct(
        AssessmentResultComponentNavigator $assessmentResultComponentNavigator,
        AssessmentResultOutcomeVariableUpdater $assessmentResultOutcomeVariableUpdater
    ) {
        $this->resultNavigator = $assessmentResultComponentNavigator;
        $this->outcomeVariableUpdater = $assessmentResultOutcomeVariableUpdater;
    }

    public function update(
        DeliveryExecution $deliveryExecution,
        AssessmentTestInterface $assessmentTest,
        AssessmentResultInterface $assessmentResult,
        AssessmentResultUpdate $assessmentResultUpdate,
        bool $isAppeal = false,
    ): void {
        foreach ($assessmentTest->getExternallyScoredItems() as $item) {
            if (
                $this->validateItemResult($item, $assessmentResult) &&
                $this->validateScorability($item)
            ) {
                $this->updateResult($item, $deliveryExecution, $assessmentResult, $assessmentResultUpdate, $isAppeal);
            }
        }
    }

    private function validateItemResult(
        AssessmentItemInterface $item,
        AssessmentResultInterface $assessmentResult
    ): bool {
        return $assessmentResult->hasItemResponse($item->getIdentifier());
    }
    
    private function validateScorability(AssessmentItemInterface $item): bool
    {
        return $item->isHumanScored();
    }

    private function updateResult(
        AssessmentItemInterface $item,
        DeliveryExecution $deliveryExecution,
        AssessmentResultInterface $assessmentResult,
        AssessmentResultUpdate $assessmentResultUpdate,
        bool $isAppeal,
    ): void {
        $scorableItem = $this->getScorableItemById($item->getIdentifier(), $deliveryExecution);
        $itemResult = $this->getItemResultById($item->getIdentifier(), $assessmentResult);
        $itemResultUpdate = $this->updateItemResult($scorableItem, $itemResult, $isAppeal);

        $assessmentResultUpdate->addItemResult($itemResultUpdate);
    }

    private function getScorableItemById(string $itemId, DeliveryExecution $deliveryExecution): ScorableItem
    {
        $scorableItem = $deliveryExecution->getScorableItemById($itemId);

        if (null === $scorableItem) {
            throw UpdateAssessmentResultException::onScorableItemNotFoundByIdentifier($itemId);
        }

        return $scorableItem;
    }

    private function getItemResultById(string $itemId, AssessmentResultInterface $assessmentResult): ItemResult
    {
        $itemResult = $this->resultNavigator->findItemResultById($itemId, $assessmentResult->getResult());

        if (null === $itemResult) {
            throw UpdateAssessmentResultException::onItemResultNotFoundByIdentifier($itemId);
        }

        return $itemResult;
    }

    private function updateItemResult(ScorableItem $scorableItem, ItemResult $itemResult, bool $isAppeal): ItemResultUpdate
    {

        $itemResultUpdate = new ItemResultUpdate(
            $this->resultNavigator->getItemId($itemResult),
            //TODO: backward compatibility - remove after communication is implemented?
            $this->getLatestScorerIdForScorableItem($scorableItem)
        );

        $totalScore = 0;

        $outcomeDeclarations = $isAppeal
            ? $scorableItem->getAppealOutcomeDeclarations()
            : $scorableItem->getOutcomeDeclarations()
        ;

        foreach ($outcomeDeclarations as $outcomeDeclaration) {
            $variableId = $outcomeDeclaration['outcomeDeclarationId'];
            $score = (float)$outcomeDeclaration['score'];
            $totalScore += $score;

            $itemResultUpdate->addOutcomeVariable(
                $this->outcomeVariableUpdater->replaceVariableValue($variableId, $score, $itemResult)
            );
        }

        $itemResultUpdate->addOutcomeVariable(
            $this->outcomeVariableUpdater->addValueToVariable(
                self::ITEM_TOTAL_SCORE_VARIABLE_ID,
                $totalScore,
                $itemResult
            )
        );

        return $itemResultUpdate;
    }

    private function getLatestScorerIdForScorableItem(ScorableItem $scorableItem): ?string
    {
        if (0 === count($scorableItem->getScorableElementSubmissions()->toArray())) {
            return null;
        }
        
        if (1 === count($scorableItem->getScorableElementSubmissions()->toArray())) {
            return $scorableItem->getScorableElementSubmissions()->first()->getScorerId();
        }


        $newest = null;

        /* @var ScorableElementSubmission $scorableItemSubmission*/
        foreach ($scorableItem->getScorableElementSubmissions()->toArray() as $scorableItemSubmission) {
            if (null === $newest) {
                $newest = $scorableItemSubmission;
                continue;
            }

            if ($newest->getSubmittedAt() < $scorableItemSubmission->getSubmittedAt()) {
                $newest = $scorableItemSubmission;
            }
        }

        return $newest->getScorerId();
    }
}
