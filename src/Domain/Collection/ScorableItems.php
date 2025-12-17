<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Collection;

use App\Domain\Entity\ScorableItem;
use Doctrine\Common\Collections\ArrayCollection;
use DomainException;

class ScorableItems extends ArrayCollection
{
    public function __construct(array $elements = [])
    {
        foreach ($elements as $element) {
            $this->ensureElementIsSupported($element);
        }

        parent::__construct($elements);
    }

    public function getMap(): array
    {
        return array_merge(
            ...array_map(
                static function (ScorableItem $scorableItem): array {
                    return [$scorableItem->getQtiIdentifier() => $scorableItem->getResponse()];
                },
                $this->toArray()
            )
        );
    }

    public function getIds(): array
    {
        return array_map(fn(ScorableItem $scorableItem) => $scorableItem->getId(), $this->toArray());
    }

    /** @throws DomainException */
    public function offsetSet($offset, $value)
    {
        $this->ensureElementIsSupported($value);
        parent::offsetSet($offset, $value);
    }

    /** @throws DomainException */
    public function set($key, $value)
    {
        $this->ensureElementIsSupported($value);
        parent::set($key, $value);
    }

    /** @throws DomainException */
    public function add($element):? bool
    {
        $this->ensureElementIsSupported($element);

        return parent::add($element);
    }

    private function ensureElementIsSupported($element)
    {
        if (!$element instanceof ScorableItem) {
            throw new DomainException('Unsupported object');
        }
    }
}
