<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableElementSubmission;
use App\Domain\Entity\ScorableTest;
use App\Domain\ValueObject\TaskType;

class ScorableElementSubmissionFactory
{
    public function createScorableItemSubmission(
        string $scorerId,
        string $taskType,
        ScorableItem $scorableItem,
        bool $suspicious,
        bool $notEnoughBasisForAssessment,
        array $outcomeDeclarations,
        bool $appeal,
        bool $isAdministrative,
    ): ScorableElementSubmission
    {
        $submission = new ScorableElementSubmission(
            $scorerId,
            TaskType::fromString($taskType),
            $outcomeDeclarations,
            $suspicious,
            $notEnoughBasisForAssessment,
            $appeal,
            $isAdministrative,
        );

        $submission->setScorableItem($scorableItem);

        return $submission;
    }

    public function createScorableTestSubmission(
        string $scorerId,
        string $taskType,
        ScorableTest $scorableTest,
        bool $suspicious,
        bool $notEnoughBasisForAssessment,
        array $outcomeDeclarations,
        bool $appeal,
        bool $isAdministrative,
    ): ScorableElementSubmission
    {
        $submission = new ScorableElementSubmission(
            $scorerId,
            TaskType::fromString($taskType),
            $outcomeDeclarations,
            $suspicious,
            $notEnoughBasisForAssessment,
            $appeal,
            $isAdministrative,
        );

        $submission->setScorableTest($scorableTest);

        return $submission;
    }
}