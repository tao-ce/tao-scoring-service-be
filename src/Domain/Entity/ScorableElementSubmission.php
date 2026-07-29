<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\TaskType;
use Carbon\Carbon;
use DateTimeInterface;

class ScorableElementSubmission implements EntityInterface
{
    private ?int $id = null;

    private ?ScorableItem $scorableItem = null;
    private ?ScorableTest $scorableTest = null;

    private string $taskType;
    private DateTimeInterface $submittedAt;

    /**
     * @example
     *  $outcomeDeclarations = [
     *    ['outcomeDeclarationId' => 'SCORE', 'score' => 5],
     *    ['outcomeDeclarationId' => 'CONTENT', 'score' => 2]
     *  ]
     */
    public function __construct(
        private readonly string         $scorerId,
        TaskType                        $taskType,
        private readonly array          $outcomeDeclarations = [],
        private readonly bool           $suspicious = false,
        private readonly bool           $notEnoughBasisForAssessment = false,
        private readonly bool           $appeal = false,
        private readonly bool           $isAdministrative = false,
        private ?string                 $notEnoughBasisForAssessmentNote = null,
    )
    {
        $this->submittedAt  = Carbon::now();
        $this->taskType     = $taskType->asString();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setScorableItem(ScorableItem $scorableItem): void
    {
        $this->scorableItem = $scorableItem;
    }
    public function getScorableItem(): ?ScorableItem
    {
        return $this->scorableItem;
    }

    public function setScorableTest(ScorableTest $scorableTest): void
    {
        $this->scorableTest = $scorableTest;
    }
    public function getScorableTest(): ?ScorableTest
    {
        return $this->scorableTest;
    }

    public function getScorableElement(): ScorableTest|ScorableItem
    {
        return $this->getScorableTest() ?? $this->getScorableItem();
    }

    public function getScorableElementId(): ?int
    {
        return $this->getScorableTest()?->getId() ?? $this->getScorableItem()?->getId();
    }

    public function getScorerId(): string
    {
        return $this->scorerId;
    }

    public function getTaskType(): TaskType
    {
        return TaskType::fromString($this->taskType);
    }

    public function getOutcomeDeclarations(): array
    {
        return $this->outcomeDeclarations;
    }

    public function isSuspicious(): bool
    {
        return $this->suspicious;
    }

    public function hasNotEnoughBasisForAssessment(): bool
    {
        return $this->notEnoughBasisForAssessment;
    }

    public function isAppeal(): bool
    {
        return $this->appeal;
    }

    public function getSubmittedAt(): DateTimeInterface
    {
        return $this->submittedAt;
    }

    public function getNotEnoughBasisForAssessmentNote(): ?string
    {
        return $this->notEnoughBasisForAssessmentNote;
    }

    public function setNotEnoughBasisForAssessmentNote(?string $notEnoughBasisForAssessmentNote): void
    {
        $this->notEnoughBasisForAssessmentNote = $notEnoughBasisForAssessmentNote;
    }

    public function isAdministrative(): bool
    {
        return $this->isAdministrative;
    }
}
