<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Assessment;

use App\Qti\AssessmentResult\AssessmentResultInterface;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Registry\ScoringEngineRegistry;

class AssessmentItemsFilter
{
    private ScoringEngineRegistry $scoringEngineRegistry;

    public function __construct(ScoringEngineRegistry $scoringEngineRegistry)
    {
        $this->scoringEngineRegistry = $scoringEngineRegistry;
    }

    public function filterFromTest(
        AssessmentTestInterface $assessmentTest,
        AssessmentResultInterface $assessmentResults
    ): AssessmentItemCollection {
        $itemsFiltered = [];
        $itemsFromTest = $assessmentTest->getItems();
        foreach ($itemsFromTest as $assessmentItem) {
            if ($this->validateItem($assessmentItem, $assessmentResults)) {
                $itemsFiltered[] = $assessmentItem;
            }
        }

        return new AssessmentItemCollection(...$itemsFiltered);
    }

    private function validateItem(
        AssessmentItemInterface $assessmentItem,
        AssessmentResultInterface $assessmentResults
    ): bool {
        return $this->validateItemEngine($assessmentItem)
            && $this->validateItemResult($assessmentItem, $assessmentResults);
    }

    private function validateItemEngine(AssessmentItemInterface $assessmentItem): bool
    {
        try {
            $this->scoringEngineRegistry->getScoringEngineForItem($assessmentItem);
        } catch (UnprocessableItemException $exception) {
            return false;
        }

        return true;
    }

    private function validateItemResult(
        AssessmentItemInterface $assessmentItem,
        AssessmentResultInterface $assessmentResults
    ): bool {
        return $assessmentResults->hasItemResponse($assessmentItem->getIdentifier());
    }
}
