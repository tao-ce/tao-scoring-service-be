<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\StatusException;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

Abstract class AbstractScorableElement implements EntityInterface
{
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_PENDING = 'pending';
    public const STATUS_SCORED = 'scored';
    public const STATUS_APPEAL_SCORED = 'appealScored';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    protected ?int $id = null;
    protected ?DeliveryExecution $deliveryExecution = null;
    protected string $status = self::STATUS_PENDING;
    protected Collection $scorableElementSchedules;
    protected Collection $scorableElementSubmissions;

    /**
     * @example
     *  $outcomeDeclarations = [
     *    ['outcomeDeclarationId' => 'SCORE', 'score' => 5],
     *    ['outcomeDeclarationId' => 'CONTENT', 'score' => 2]
     *  ]
     */
    protected array $outcomeDeclarations = [];

    /**
     * @example
     *  $appealOutcomeDeclarations = [
     *    ['outcomeDeclarationId' => 'SCORE', 'score' => 5],
     *    ['outcomeDeclarationId' => 'CONTENT', 'score' => 2]
     *  ]
     */
    protected array $appealOutcomeDeclarations = [];

    public function __construct()
    {
        $this->scorableElementSchedules = new ArrayCollection();
        $this->scorableElementSubmissions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }
    public function getOutcomeDeclarations(): array
    {
        return $this->outcomeDeclarations;
    }

    /** @param array[] $outcomeDeclarations */
    public function setOutcomeDeclarations(array $outcomeDeclarations): self
    {
        $this->outcomeDeclarations = $outcomeDeclarations;

        return $this;
    }

    public function getOutcomeDeclarationValueById(string $outcomeDeclarationId): ?int
    {
        foreach ($this->outcomeDeclarations as $outcomeDeclaration) {
            if ($outcomeDeclaration['outcomeDeclarationId'] === $outcomeDeclarationId) {
                return $outcomeDeclaration['score'];
            }
        }

        return null;
    }

    public function getAppealOutcomeDeclarations(): array
    {
        return $this->appealOutcomeDeclarations;
    }

    /** @param array[] $appealOutcomeDeclarations */
    public function setAppealOutcomeDeclarations(array $appealOutcomeDeclarations): self
    {
        $this->appealOutcomeDeclarations = $appealOutcomeDeclarations;

        return $this;
    }

    public function getAppealOutcomeDeclarationValueById(string $outcomeDeclarationId): ?int
    {
        foreach ($this->appealOutcomeDeclarations as $outcomeDeclaration) {
            if ($outcomeDeclaration['outcomeDeclarationId'] === $outcomeDeclarationId) {
                return $outcomeDeclaration['score'];
            }
        }

        return null;
    }

    public function getDeliveryExecution(): ?DeliveryExecution
    {
        return $this->deliveryExecution;
    }

    public function setDeliveryExecution(DeliveryExecution $deliveryExecution): self
    {
        $this->deliveryExecution = $deliveryExecution;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        if (!$this->isStatusValid($status)) {
            throw StatusException::invalidValue($status);
        }

        $this->status = $status;
    }

    public function setStatusScored(): void
    {
        $this->setStatus(self::STATUS_SCORED);
    }

    public function setStatusAppealScored(): void
    {
        $this->setStatus(self::STATUS_APPEAL_SCORED);
    }

    private function isStatusValid(string $status): bool
    {
        return in_array($status, self::getAvailableStatuses(), true);
    }

    abstract public function addScorableElementSchedule(ScorableElementSchedule $scorableElementSchedule): self;

    public function getScorableElementSchedules(): Collection
    {
        return $this->scorableElementSchedules;
    }

    public function getScorableElementSchedulesCount(): int
    {
        return $this->scorableElementSchedules->count();
    }

    public function getScorableElementSubmissions(): Collection
    {
        return $this->scorableElementSubmissions;
    }

    public static function getAvailableStatuses(): array
    {
        return [
            self::STATUS_SCHEDULED,
            self::STATUS_PENDING,
            self::STATUS_SCORED,
            self::STATUS_APPEAL_SCORED,
            self::STATUS_FAILED,
            self::STATUS_CANCELLED,
        ];
    }
}
