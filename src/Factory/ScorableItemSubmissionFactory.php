<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableItemSubmission;
use App\Domain\ValueObject\TaskType;

class ScorableItemSubmissionFactory
{
    public function createScorableItemSubmission(string $scorerId, string $taskType, ScorableItem $scorableItem, array $outcomeDeclarations): ScorableItemSubmission
    {
        return new ScorableItemSubmission(
            $scorerId,
            TaskType::fromString($taskType),
            $scorableItem,
            $outcomeDeclarations
        );
    }
}