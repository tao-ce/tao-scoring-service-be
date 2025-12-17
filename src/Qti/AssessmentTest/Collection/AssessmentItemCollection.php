<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Collection;

use App\Qti\AssessmentTest\AssessmentItemInterface;
use Countable;

class AssessmentItemCollection implements Countable
{
    /** @var AssessmentItemInterface[] */
    private array $items = [];

    public function __construct(AssessmentItemInterface ...$items)
    {
        foreach ($items as $item) {
            $this->addItem($item);
        }
    }

    public function addItem(AssessmentItemInterface $item): void
    {
        $this->items[$item->getIdentifier()] = $item;
    }

    /**
     * @return AssessmentItemInterface[]
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function count(): int
    {
        return count($this->items);
    }
}
