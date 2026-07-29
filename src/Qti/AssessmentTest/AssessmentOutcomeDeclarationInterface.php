<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest;

use qtism\data\state\OutcomeDeclaration;

interface AssessmentOutcomeDeclarationInterface
{
    public static function fromQtiOutcomeDeclaration(OutcomeDeclaration $outcomeDeclaration): AssessmentOutcomeDeclarationInterface;
    public function getIdentifier(): string;
    public function getScoringScale(): ?ScoringScale;
    public function setScoringScale(ScoringScale $scoringScale): void;
}
