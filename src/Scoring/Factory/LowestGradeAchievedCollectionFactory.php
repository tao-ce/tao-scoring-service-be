<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Factory;

use App\Domain\Collection\ScorableElementSubmissionCollection;
use App\Domain\Entity\ScorableElementSubmission;
use App\Scoring\Merger\LowestGradeAchievedMerger;
use App\Scoring\Model\LowestGradeAchievedCollection;

class LowestGradeAchievedCollectionFactory
{
    public function __construct(
        private readonly LowestGradeAchievedFactory $lowestGradeAchievedFactory,
        private readonly LowestGradeAchievedMerger $lowestGradeAchievedMerger,
    ){ }

    public function createReducedCollectionFromScorableElementsSubmissions(ScorableElementSubmissionCollection $submissions): LowestGradeAchievedCollection
    {
        $collection = new LowestGradeAchievedCollection();

        /** @var ScorableElementSubmission $submission */
        foreach ($submissions->toArray() as $submission) {

            $scorerId = $submission->getScorerId();
            $lowestGradeAchieved = $this->lowestGradeAchievedFactory->createFromSubmission($submission);
            $existingLowestGradeAchieved = $collection->getElement($scorerId);

            if ($existingLowestGradeAchieved === null) {
                $collection->setElement($scorerId, $lowestGradeAchieved);

                continue;
            }

            $mergedLowestGradeAchieved = $this->lowestGradeAchievedMerger->merge(
                $lowestGradeAchieved,
                $existingLowestGradeAchieved
            );

            $collection->setElement($scorerId, $mergedLowestGradeAchieved);
        }

        return $collection;
    }
}
