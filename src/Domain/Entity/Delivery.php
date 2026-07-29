<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use Carbon\Carbon;
use DateTimeInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

class Delivery implements EntityInterface
{
    private ?int $id = null;
    private DateTimeInterface $receivedAt;
    private Collection $deliveryExecutions;

    private bool $isTestLevelScorable = false;
    private bool $isItemLevelScorable = false;
    private array $eligibleEngines = [];
    private ?ResponseHandler $responseHandler = null;

    public function __construct(
        private string $taoIdentifier,
        private string $testTitle,
        private string $testQtiIdentifier,
        private string $tenantId,
        private ?string $defaultLocale = null
    ) {
        $this->receivedAt = Carbon::now();
        $this->deliveryExecutions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTaoIdentifier(): string
    {
        return $this->taoIdentifier;
    }

    public function getTestTitle(): string
    {
        return $this->testTitle;
    }

    public function getTestQtiIdentifier(): string
    {
        return $this->testQtiIdentifier;
    }

    public function getReceivedAtTimestamp(): int
    {
        return $this->receivedAt->getTimestamp();
    }

    public function addDeliveryExecution(DeliveryExecution $deliveryExecution): self
    {
        $this->deliveryExecutions->add($deliveryExecution);
        $deliveryExecution->setDelivery($this);

        return $this;
    }

    public function getDeliveryExecutions(): Collection
    {
        return $this->deliveryExecutions;
    }

    public function addEligibleEngine(string $engineName): self
    {
        $this->eligibleEngines[] = $engineName;

        return $this;
    }

    public function getDefaultLocale(): ?string
    {
        return $this->defaultLocale;
    }

    public function isEligible(string $engineName): bool
    {
        return in_array($engineName, $this->eligibleEngines);
    }

    public function hasEligibleEngines(): bool
    {
        return 0 !== count($this->eligibleEngines);
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }

    public function getResponseHandler(): ?ResponseHandler
    {
        return $this->responseHandler;
    }


    public function isTestLevelScorable(): bool
    {
        return $this->isTestLevelScorable;
    }

    public function setIsTestLevelScorable(bool $isTestLevelScorable): void
    {
        $this->isTestLevelScorable = $isTestLevelScorable;
    }

    public function isItemLevelScorable(): bool
    {
        return $this->isItemLevelScorable;
    }

    public function setIsItemLevelScorable(bool $isItemLevelScorable): void
    {
        $this->isItemLevelScorable = $isItemLevelScorable;
    }
}
