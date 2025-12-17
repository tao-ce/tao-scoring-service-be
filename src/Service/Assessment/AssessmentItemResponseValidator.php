<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Assessment;

use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Registry\ScoringEngineRegistry;

class AssessmentItemResponseValidator
{
    private ScoringEngineRegistry $scoringEngineRegistry;

    public function __construct(ScoringEngineRegistry $scoringEngineRegistry)
    {
        $this->scoringEngineRegistry = $scoringEngineRegistry;
    }

    public function validate(AssessmentItemInterface $item, AssessmentResponse $response): bool
    {
        try {
            $scoringEngines = $this->scoringEngineRegistry->getScoringEnginesForItem($item);
        } catch (UnprocessableItemException $unprocessableItemException) {
            return false;
        }
        
        foreach($scoringEngines->getAll() as $scoringEngine) {
            if($scoringEngine->validateResponse($item, $response)) {
                return true;
            }
        }

        return false;
    }
}
