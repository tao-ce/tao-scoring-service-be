<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Model;

use App\Scoring\Evaluator\Interface\GradeAchievedEvaluableInterface;
use App\Scoring\Evaluator\Interface\NotEnoughBasisEvaluableInterface;

class LowestGradeAchieved implements NotEnoughBasisEvaluableInterface, GradeAchievedEvaluableInterface
{
    private ?int  $gradeAchieved = null;
    private bool  $isSuspicious = false;
    private bool  $isNotEnoughBasisForAssessment = false;
    private array $lowestScores = [];

    public function setCompareGradeAchieved(int $gradeAchieved): void
    {
        if (null === $this->gradeAchieved || $gradeAchieved < $this->gradeAchieved) {
            $this->gradeAchieved = $gradeAchieved;
        }
    }

    public function setCompareSuspicious(bool $isSuspicious): void
    {
        if ($isSuspicious) {
            $this->isSuspicious = true;
        }
    }

    public function setCompareNotEnoughBasisForAssessment(bool $isNotEnoughBasisForAssessment): void
    {
        if ($isNotEnoughBasisForAssessment) {
            $this->isNotEnoughBasisForAssessment = true;
        }
    }

    public function setCompareLowestScore(string $key, int $score): void
    {
        if (!isset($this->lowestScores[$key]) || $score < $this->lowestScores[$key]) {
            $this->lowestScores[$key] = $score;
        }
    }

    public function getGradeAchieved(): ?int
    {
        return $this->gradeAchieved;
    }

    public function getIsSuspicious(): bool
    {
        return $this->isSuspicious;
    }

    public function getIsNotEnoughBasisForAssessment(): bool
    {
        return $this->isNotEnoughBasisForAssessment;
    }

    public function resetGradeAchieved(): void
    {
        $this->gradeAchieved = null;
    }

    public function resetLowestScores(): void
    {
        $this->lowestScores = [];
    }

    public function getLowestScores(): array
    {
        return $this->lowestScores;
    }

    public function toOutcomeDeclarationMap(): array
    {
        $outcomeDeclarations = [];

        foreach ($this->lowestScores as $lowestScoreKey => $lowestScoreValue) {
            $outcomeDeclarations[] = ['outcomeDeclarationId' => $lowestScoreKey, 'score' => $lowestScoreValue];
        }

        return $outcomeDeclarations;
    }
}
