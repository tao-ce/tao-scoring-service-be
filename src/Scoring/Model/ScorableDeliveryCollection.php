<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Model;

use App\Domain\Entity\Delivery;

class ScorableDeliveryCollection
{
    /** @var Delivery */
    private $delivery;

    /** @var array[] */
    private $items;

    public function __construct(Delivery $delivery)
    {
        $this->delivery = $delivery;
        $this->items = [];
    }

    public function getDelivery(): Delivery
    {
        return $this->delivery;
    }

    /** @return array[] */
    public function getItems(): array
    {
        return $this->items;
    }

    public function addItem(array $item): void
    {
        $this->items[] = $item;
    }
}
