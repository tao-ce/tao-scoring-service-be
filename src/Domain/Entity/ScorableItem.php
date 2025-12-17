<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\StatusException;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

class ScorableItem implements EntityInterface
{
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_PENDING = 'pending';
    public const STATUS_SCORED = 'scored';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    private ?int $id = null;
    private string $qtiIdentifier;
    private ?array $response = null;
    private ?DeliveryExecution $deliveryExecution = null;
    private string $status = self::STATUS_PENDING;
    private Collection $scorableItemSchedules;

    private Collection $scorableItemSubmissions;

    /**
     * @example
     *  $outcomeDeclarations = [
     *    ['outcomeDeclarationId' => 'SCORE', 'score' => 5],
     *    ['outcomeDeclarationId' => 'CONTENT', 'score' => 2]
     *  ]
     */
    private array $outcomeDeclarations = [];

    public function __construct(string $qtiIdentifier)
    {
        $this->qtiIdentifier = $qtiIdentifier;
        $this->scorableItemSchedules = new ArrayCollection();
        $this->scorableItemSubmissions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQtiIdentifier(): string
    {
        return $this->qtiIdentifier;
    }

    public function getOutcomeDeclarations(): array
    {
        return $this->outcomeDeclarations;
    }

    public function getResponse(): ?array
    {
        return $this->response;
    }

    public function setResponse(?array $response): self
    {
        $this->response = $response;

        return $this;
    }

    /** @param array[] $outcomeDeclarations */
    public function setOutcomeDeclarations(array $outcomeDeclarations): self
    {
        $this->outcomeDeclarations = $outcomeDeclarations;

        return $this;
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

    private function isStatusValid(string $status): bool
    {
        return in_array($status, self::getAvailableStatuses(), true);
    }

    public function addScorableItemSchedule(ScorableItemSchedule $scorableItemSchedule): self
    {
        $this->scorableItemSchedules->add($scorableItemSchedule);
        $scorableItemSchedule->setScorableItem($this);

        return $this;
    }

    public function getScorableItemSchedules(): Collection
    {
        return $this->scorableItemSchedules;
    }

    public function getScorableItemSchedulesCount(): int
    {
        return $this->scorableItemSchedules->count();
    }

    public function getScorableItemSubmissions(): Collection
    {
        return $this->scorableItemSubmissions;
    }

    public static function getAvailableStatuses(): array
    {
        return [
            self::STATUS_SCHEDULED,
            self::STATUS_PENDING,
            self::STATUS_SCORED,
            self::STATUS_FAILED,
            self::STATUS_CANCELLED,
        ];
    }
}
