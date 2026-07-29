<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Model;

use App\Domain\Entity\Delivery;

class ScorableDeliveryCollection
{

    private $items = [];
    private array $tests = [];

    public function __construct(private readonly Delivery $delivery)
    { }

    public function getDelivery(): Delivery
    {
        return $this->delivery;
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function addItem(array $item): void
    {
        $this->items[] = $item;
    }

    public function getTests(): array
    {
        return $this->tests;
    }

    public function addTest(array $test): void
    {
        $this->tests[] = $test;
    }
}
