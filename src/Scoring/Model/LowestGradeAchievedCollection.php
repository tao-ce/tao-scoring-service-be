<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Model;

class LowestGradeAchievedCollection
{
    private array $elements = [];

    public function setElement(string $key, LowestGradeAchieved $lowestGradeAchieved): void
    {
        $this->elements[$key] = $lowestGradeAchieved;
    }

    public function getElement(string $key): ?LowestGradeAchieved
    {
        return $this->elements[$key] ?? null;
    }

    public function toArray(): array
    {
        return $this->elements;
    }

    public function count(): int
    {
        return count($this->elements);
    }
}
