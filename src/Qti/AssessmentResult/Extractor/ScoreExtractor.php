<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Extractor;

use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use qtism\data\results\AssessmentResult;
use qtism\data\results\ItemResult;
use qtism\data\results\ItemVariable;
use qtism\data\results\ResultOutcomeVariable;

class ScoreExtractor
{
    private const ITEM_VARIABLE_SCORE = 'SCORE';
    private const ITEM_VARIABLE_MAX_SCORE = 'MAXSCORE';

    /**
     * Extracts the total score and total max score values from the given AssessmentResult.
     */
    public function extract(AssessmentResult $assessmentResult, AssessmentResultUpdate $resultUpdate): ExtractedScore
    {
        $scores = [];
        $extractedScore = new ExtractedScore();

        /** @var ItemResult $itemResult */
        foreach ($assessmentResult->getItemResults() as $itemResult) {
            if (!$itemResult->hasItemVariables()) {
                continue;
            }

            /** @var ItemVariable $itemVariable */
            foreach ($itemResult->getItemVariables() as $itemVariable) {
                if (!$itemVariable instanceof ResultOutcomeVariable) {
                    continue;
                }

                $values = $itemVariable->getValues();
                if (null === $values || !count($values)) {
                    continue;
                }

                switch ($itemVariable->getIdentifier()->getValue()) {
                    case self::ITEM_VARIABLE_SCORE:
                        $identifier = $itemResult->getIdentifier()->getValue();
                        if (!isset($scores[$identifier])) {
                            $scores[$identifier] = 0;
                        }
                        $scores[$identifier] += (float)$values[0]->getValue();
                        break;
                    case self::ITEM_VARIABLE_MAX_SCORE:
                        $extractedScore->addMaxScore((float)$values[0]->getValue());
                        break;
                }
            }
        }

        foreach ($resultUpdate->getItemResults() as $itemResultUpdate) {
            $identifier = $itemResultUpdate->getIdentifier();
            if (!isset($scores[$identifier])) {
                continue;
            }


            foreach ($itemResultUpdate->getOutcomeVariables() as $outcomeVariableUpdate) {
                if (self::ITEM_VARIABLE_SCORE !== $outcomeVariableUpdate->getIdentifier()) {
                    continue;
                }

                $scores[$identifier] = (float)$outcomeVariableUpdate->getValue();
            }
        }

        $extractedScore->addScore(array_sum($scores));

        return $extractedScore;
    }
}
