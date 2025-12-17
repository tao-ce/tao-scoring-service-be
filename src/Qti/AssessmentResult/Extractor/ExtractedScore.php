<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Extractor;

final class ExtractedScore
{
    private float $score = .0;
    private float $maxScore = .0;

    public function addScore(float $score): self
    {
        $this->score += $score;

        return $this;
    }

    public function getScore(): float
    {
        return $this->score;
    }

    public function addMaxScore(float $maxScore): self
    {
        $this->maxScore += $maxScore;

        return $this;
    }

    public function getMaxScore(): float
    {
        return $this->maxScore;
    }


}
