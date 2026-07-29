<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Collection;

use App\Qti\AssessmentTest\AssessmentOutcomeDeclarationInterface;
use Countable;

class AssessmentOutcomeDeclarationCollection implements Countable
{
    /** @var AssessmentOutcomeDeclarationInterface[] */
    private array $items = [];

    public function __construct(AssessmentOutcomeDeclarationInterface ...$items)
    {
        foreach ($items as $item) {
            $this->addItem($item);
        }
    }

    public function addItem(AssessmentOutcomeDeclarationInterface $item): void
    {
        $this->items[$item->getIdentifier()] = $item;
    }

    /**
     * @return AssessmentOutcomeDeclarationInterface[]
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
