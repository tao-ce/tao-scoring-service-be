<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Model;

use App\Domain\Entity\ScorableTest;

readonly class ScorableTestScoreCollection
{
    public function __construct(
        private ScorableTest $scorableTest,
        private array $outcomeDeclarations,
        private bool $suspicious = false,
        private bool  $notEnoughBasisForAssessment = false,
        private bool $isAppeal = false,
        private ?string  $notEnoughBasisForAssessmentNote = null,
        private bool $isAdministrative = false,
    ){ }

    public function getScorableTest(): ScorableTest
    {
        return $this->scorableTest;
    }

    public function isSuspicious(): bool
    {
        return $this->suspicious;
    }

    public function hasNotEnoughBasisForAssessment(): bool
    {
        return $this->notEnoughBasisForAssessment;
    }

    public function getOutcomeDeclarations(): array
    {
        return $this->outcomeDeclarations;
    }

    public function isAppeal(): bool
    {
        return $this->isAppeal;
    }

    public function getNotEnoughBasisForAssessmentNote(): ?string
    {
        return $this->notEnoughBasisForAssessmentNote;
    }

    public function isAdministrative(): bool
    {
        return $this->isAdministrative;
    }
}
