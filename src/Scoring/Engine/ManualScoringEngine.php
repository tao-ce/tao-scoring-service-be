<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Engine;

use App\Domain\ValueObject\ResponseHandler\EngineProcessingRule;
use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use OAT\Library\GraderMessengerBridge\Interface\ScoringEngineNameInterface;

class ManualScoringEngine extends ScoringEngine
{
    public function getName(): string
    {
        return ScoringEngineNameInterface::NAME_MANUAL;
    }

    public function supports(AssessmentItemInterface $item): bool
    {
        return $item->isHumanScored();
    }

    public function supportsTest(AssessmentTestInterface $test): bool
    {
        return $test->isHumanScored();
    }

    public function isValidEngineProcessingRule(EngineProcessingRule $engineProcessingRule): bool
    {
        return $engineProcessingRule->isValueManual() || $engineProcessingRule->isValueAny();
    }

    public function validateResponse(AssessmentItemInterface $item, AssessmentResponse $response): bool
    {
        return true;
    }
}
