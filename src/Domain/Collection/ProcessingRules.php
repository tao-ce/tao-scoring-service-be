<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Collection;

class ProcessingRules
{
    /** @var GroupProcessingRule[] */
    private array $groups = [];

    /**
     * @param GroupProcessingRule[] $groups
     */
    public function __construct(array $groups = [])
    {
        foreach ($groups as $group) {
            $this->add($group);
        }
    }

    public function add(GroupProcessingRule $group): void
    {
        $this->groups[] = $group;
    }

    public function hasEngineProcessingRules(): bool
    {
        return 0 !== count($this->getGroupsHasEngineProcessingRule());
    }

    private function getGroupsHasEngineProcessingRule(): array
    {
        return array_filter(
            $this->groups,
            static function (GroupProcessingRule $group) {
                return $group->hasEngineProcessingRule();
            }
        );
    }

    public function isEmpty(): bool
    {
        return 0 === count($this->groups);
    }

    public function getAll(): array
    {
        return $this->groups;
    }
}
