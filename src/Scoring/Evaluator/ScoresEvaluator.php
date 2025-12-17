<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Evaluator;

use App\Domain\Entity\ScorableItemSubmission;
use App\Scoring\Exception\ScoresEvaluatorException;
use Psr\Log\LoggerInterface;

class ScoresEvaluator
{
    private const OUTCOME_DECLARATION_ID = 'outcomeDeclarationId';
    private const OUTCOME_DECLARATION_SCORE = 'score';
    
    public function __construct(
        private readonly LoggerInterface $logger,
    ) { }


    /**
     * @throws ScoresEvaluatorException
     */
    public function getMatchingScores(array $groupedScorableItemSubmissions): array
    {
        $scorersIds = array_keys($groupedScorableItemSubmissions);
        $scorerIdsCnt = count($scorersIds);

        for ($i = 0; $i < $scorerIdsCnt-1; $i++) {
            $itemsSubmissions = $groupedScorableItemSubmissions[$scorersIds[$i]];

            for ($j = $i+1; $j < $scorerIdsCnt; $j ++) {
                $itemsSubmissionsToCompare = $groupedScorableItemSubmissions[$scorersIds[$j]];

                $this->logger->debug(
                    sprintf(
                        'Comparing scores of Scorers: %s:%s',
                        $scorersIds[$i],
                        $scorersIds[$j]
                    )
                );

                if ($this->compareScores($itemsSubmissions, $itemsSubmissionsToCompare)) {

                    $this->logger->debug(
                        sprintf(
                            'Matching scores found: %s:%s',
                            $scorersIds[$i],
                            $scorersIds[$j]
                        )
                    );

                    return $itemsSubmissions;
                }
            }
        }

        throw ScoresEvaluatorException::noMatchingScoresFound($scorersIds);
    }

    private function compareScores(array $itemsSubmissions, array $itemsSubmissionsToCompare): bool
    {
        //first validate count
        if (count($itemsSubmissions) !== count($itemsSubmissionsToCompare)) {
            $this->logger->debug(
                sprintf(
                    'ScorableItemsSubmissions count is invalid: %s:%s',
                    count($itemsSubmissions),
                    count($itemsSubmissionsToCompare)
                )
            );

            return false;
        }

        //then validate item ids
        if (!$this->compareItemSubmissionsIds($itemsSubmissions, $itemsSubmissionsToCompare)) {

            $this->logger->debug('ScorableItemsIds are not identical');

            return false;
        }

        foreach ($itemsSubmissions as $itemSubmissionId => $itemSubmission) {
            if (!$this->compareItems($itemSubmission, $itemsSubmissionsToCompare[$itemSubmissionId])) {

                $this->logger->debug('ScorableItemsSubmissions OutcomeDeclarations are not identical');

                return false;
            }
        }

        return true;
    }

    private function compareItemSubmissionsIds(array $itemsSubmissions, array $itemsSubmissionsToCompare): bool
    {
        $ids = array_map(fn($itemSubmission) => $itemSubmission->getScorableItem()->getId() ,$itemsSubmissions);
        $idsToCompare = array_map(fn($itemSubmission) => $itemSubmission->getScorableItem()->getId() ,$itemsSubmissionsToCompare);

        return array_diff($ids, $idsToCompare) === array_diff($idsToCompare, $ids);
    }

    private function compareItems(ScorableItemSubmission $itemSubmission, ScorableItemSubmission $itemSubmissionToCompare): bool
    {
        $outcomeDeclarations = $this->groupOutcomeDeclarations($itemSubmission->getOutcomeDeclarations());
        $outcomeDeclarationsToCompare = $this->groupOutcomeDeclarations($itemSubmissionToCompare->getOutcomeDeclarations());

        return array_diff_assoc($outcomeDeclarations, $outcomeDeclarationsToCompare) ===
            array_diff_assoc($outcomeDeclarationsToCompare, $outcomeDeclarations);
    }

    private function groupOutcomeDeclarations(array $outcomeDeclarations): array
    {
        $groupedOutcomeDeclarations = [];

        foreach ($outcomeDeclarations as $outcomeDeclaration) {

            $outcomeDeclarationId = $outcomeDeclaration[self::OUTCOME_DECLARATION_ID];
            $outcomeDeclarationScore = $outcomeDeclaration[self::OUTCOME_DECLARATION_SCORE];

            if (!isset($groupedOutcomeDeclarations[$outcomeDeclarationId])) {
                $groupedOutcomeDeclarations[$outcomeDeclarationId] = $outcomeDeclarationScore;
            }
        }

        return $groupedOutcomeDeclarations;
    }
}