<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Collection;

use App\Qti\AssessmentTest\ScoringScale;
use Countable;

class ScoringScaleCollection implements Countable
{
    private array $scoringScales = [];
    private array $interpretationToUri = [];

    public function add(ScoringScale $scoringScale, ?string $interpretationKey = null): void
    {
        $uri = $scoringScale->getUri();
        $this->scoringScales[$uri] = $scoringScale;

        // If an interpretation key is provided and it's different from the URI, store the mapping
        if ($interpretationKey !== null && $interpretationKey !== $uri) {
            $this->interpretationToUri[$interpretationKey] = $uri;
        }
    }

    public function get(string $key): ?ScoringScale
    {
        // First try direct lookup (by URI)
        if (isset($this->scoringScales[$key])) {
            return $this->scoringScales[$key];
        }

        // Then try lookup by interpretation string
        if (isset($this->interpretationToUri[$key])) {
            $uri = $this->interpretationToUri[$key];
            return $this->scoringScales[$uri] ?? null;
        }

        return null;
    }

    public function count(): int
    {
        return count($this->scoringScales);
    }
}
