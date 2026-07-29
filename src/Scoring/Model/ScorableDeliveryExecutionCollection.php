<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Model;

use App\Domain\Collection\ScorableItems;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableTest;

class ScorableDeliveryExecutionCollection
{
    private DeliveryExecution $deliveryExecution;

    /** @var string[][] */
    private array $qtiIdentifiers;
    
    private ScorableItems $scorableItems;
    private ?ScorableTest $scorableTest = null;

    public function __construct(DeliveryExecution $deliveryExecution)
    {
        $this->deliveryExecution = $deliveryExecution;
        $this->qtiIdentifiers = [];
        $this->scorableItems = new ScorableItems();
    }

    public function getDeliveryExecution(): DeliveryExecution
    {
        return $this->deliveryExecution;
    }

    public function getQtiIdentifiers(): array
    {
        return $this->qtiIdentifiers;
    }

    public function addQtiIdentifier(string $qtiIdentifier, array $responseIdentifiers = []): void
    {
        $this->qtiIdentifiers[$qtiIdentifier] = $responseIdentifiers;
    }
    
    public function addScorableItem(ScorableItem $scorableItem): self
    {
        $this->scorableItems->add($scorableItem);
        
        return $this;
    }
    
    public function getScorableItems(): ScorableItems
    {
        return $this->scorableItems;
    }

    public function getScorableTest(): ?ScorableTest
    {
        return $this->scorableTest;
    }

    public function setScorableTest(?ScorableTest $scorableTest): void
    {
        $this->scorableTest = $scorableTest;
    }
}
