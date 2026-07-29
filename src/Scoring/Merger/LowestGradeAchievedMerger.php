<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Merger;

use App\Scoring\Model\LowestGradeAchieved;

class LowestGradeAchievedMerger
{
    public function merge(LowestGradeAchieved $firstLowestGradeAchieved, LowestGradeAchieved $secondLowestGradeAchieved): LowestGradeAchieved
    {
        $returnLowestGradeAchieved = new LowestGradeAchieved();

        $this->mergeLowestGradeAchieved($firstLowestGradeAchieved, $returnLowestGradeAchieved);
        $this->mergeLowestGradeAchieved($secondLowestGradeAchieved, $returnLowestGradeAchieved);

        return $returnLowestGradeAchieved;
    }

    private function mergeLowestGradeAchieved(LowestGradeAchieved $mergeFrom, LowestGradeAchieved $mergeTo): void
    {
        $mergeTo->setCompareNotEnoughBasisForAssessment($mergeFrom->getIsNotEnoughBasisForAssessment());
        $mergeTo->setCompareSuspicious($mergeFrom->getIsSuspicious());

        if (!$mergeTo->getIsNotEnoughBasisForAssessment() && null !== $mergeFrom->getGradeAchieved()) {

            $mergeTo->setCompareGradeAchieved($mergeFrom->getGradeAchieved());

            foreach ($mergeFrom->getLowestScores() as $lowestScoreId => $lowestScore) {
                $mergeTo->setCompareLowestScore($lowestScoreId, $lowestScore);
            }

        } else {
            $mergeTo->resetGradeAchieved();
            $mergeTo->resetLowestScores();
        }
    }
}
