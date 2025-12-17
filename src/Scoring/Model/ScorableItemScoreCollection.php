<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Model;

use App\Domain\Entity\ScorableItem;

readonly class ScorableItemScoreCollection
{
    public function __construct(
        private ScorableItem $scorableItem,
        private array $outcomeDeclarations,
    ){ }

    public function getScorableItem(): ScorableItem
    {
        return $this->scorableItem;
    }

    public function getOutcomeDeclarations(): array
    {
        return $this->outcomeDeclarations;
    }
}
