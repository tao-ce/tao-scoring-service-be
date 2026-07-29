<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Factory;

use App\Domain\Entity\ScorableElementSubmission;
use App\Scoring\Model\LowestGradeAchieved;

class LowestGradeAchievedFactory
{
    public function createFromSubmission(ScorableElementSubmission $submission): LowestGradeAchieved
    {
        $lowestGradeAchieved = new LowestGradeAchieved();

        $lowestGradeAchieved->setCompareNotEnoughBasisForAssessment($submission->hasNotEnoughBasisForAssessment());
        $lowestGradeAchieved->setCompareSuspicious($submission->isSuspicious());

        if(!$lowestGradeAchieved->getIsNotEnoughBasisForAssessment()) {
            foreach ($submission->getOutcomeDeclarations() as $outcomeDeclaration) {
                $lowestGradeAchieved->setCompareGradeAchieved($outcomeDeclaration['score']);
                $lowestGradeAchieved->setCompareLowestScore($outcomeDeclaration['outcomeDeclarationId'], $outcomeDeclaration['score']);
            }
        }

        return $lowestGradeAchieved;
    }
}
