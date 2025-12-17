<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Flusher;

use App\Scoring\Engine\ScoringEngineInterface;
use App\Scoring\Registry\ScoringEngineRegistry;
use Throwable;

class ScoringEnginesFlusher implements ScoringEnginesFlusherInterface
{
    private ScoringEngineRegistry $scoringEngineRegistry;
    
    public function __construct(ScoringEngineRegistry $scoringEngineRegistry)
    {
        $this->scoringEngineRegistry = $scoringEngineRegistry;
    }
    
    /**
     * @throws Throwable
     */
    public function flushDeliveries(): void
    {
        foreach ($this->getScoringEngines() as $scoringEngine) {
            $scoringEngine->flushDeliveries();
        }
    }
    
    /**
     * @throws Throwable
     */
    public function flushResponses(): void
    {
        foreach ($this->getScoringEngines() as $scoringEngine) {
            $scoringEngine->flushResponses();
        }
    }
    
    /**
     * @return ScoringEngineInterface[]
     */
    private function getScoringEngines(): array
    {
        return $this->scoringEngineRegistry->getAvailableScoringEngines();
    }
}
