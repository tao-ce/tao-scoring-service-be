<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use DateTimeInterface;
use DomainException;

class ScorableElementSchedule implements EntityInterface
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_SENT = 'sent';
    public const STATUS_CANCELLED = 'cancelled';

    private ?int $id = null;
    private ?ScorableItem $scorableItem = null;
    private ?ScorableTest $scorableTest = null;
    private string $engineName;
    private ?DateTimeInterface $schedule = null;
    private string $status;

    public function __construct(string $engineName, DateTimeInterface $schedule)
    {
        $this->engineName = $engineName;
        $this->schedule = $schedule;
        $this->status = self::STATUS_PENDING;
    }
    public function getId(): int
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

    public function getSchedule(): ?DateTimeInterface
    {
        return $this->schedule;
    }

    public function getEngineName(): string
    {
        return $this->engineName;
    }
    public function getStatus(): string
    {
        return $this->status;
    }
    /**
     * @throws DomainException
     */
    public function setStatus(string $status): self
    {
        if (!in_array($status, self::getAvailableStatuses(), true)) {
            throw new DomainException(sprintf('%d is not allowed status value', $status));
        }

        $this->status = $status;

        return $this;
    }

    private function getAvailableStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_SENT,
            self::STATUS_CANCELLED
        ];
    }

    public function getScorableElementIdentifier(): ?string
    {
        return $this->getScorableTest()?->getTestIdentifier() ?? $this->getScorableItem()?->getQtiIdentifier();
    }
}
