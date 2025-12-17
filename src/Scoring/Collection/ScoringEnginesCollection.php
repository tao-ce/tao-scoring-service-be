<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Collection;

use App\Scoring\Engine\ScoringEngineInterface;

class ScoringEnginesCollection
{
    /** @var ScoringEngineInterface[] */
    private array $engines = [];
    
    /**
     * @param ScoringEngineInterface[] $engines
     */
    public function __construct(array $engines = [])
    {
        $this->add(...$engines);
    }
    
    /**
     * @param ScoringEngineInterface[] $engines
     */
    public static function fromArray(array $engines): self
    {
        return new self($engines);
    }
    
    private function add(ScoringEngineInterface ...$engines): void
    {
        foreach ($engines as $engine) {
            $this->engines[] = $engine;
        }
    }
    
    public function getAll(): array
    {
        return $this->engines;
    }
}