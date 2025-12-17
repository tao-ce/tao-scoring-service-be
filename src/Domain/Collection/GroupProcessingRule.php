<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Collection;

use App\Domain\ValueObject\ProcessingRuleInterface;
use App\Domain\ValueObject\ResponseHandler\EngineProcessingRule;
use App\Domain\ValueObject\ResponseHandler\ScheduleProcessingRule;
use Countable;

class GroupProcessingRule implements Countable
{
    /** @var ProcessingRuleInterface[] */
    private array $rules = [];

    /**
     * @param ProcessingRuleInterface[] $rules
     */
    public function __construct(array $rules = [])
    {
        foreach ($rules as $rule) {
            $this->add($rule);
        }
    }

    public function add(ProcessingRuleInterface $rule): void
    {
        $this->rules[$rule->getName()] = $rule;
    }

    public function hasEngineProcessingRule(): bool
    {
        return null !== $this->getEngineProcessingRule();
    }

    public function getEngineProcessingRule(): ?EngineProcessingRule
    {
        $engineProcessingRule = $this->rules[EngineProcessingRule::getName()] ?? null;

        return $engineProcessingRule instanceof EngineProcessingRule ? $engineProcessingRule : null;
    }

    public function getScheduleProcessingRule(): ?ScheduleProcessingRule
    {
        $scheduleProcessingRule = $this->rules[ScheduleProcessingRule::getName()] ?? null;

        return $scheduleProcessingRule instanceof ScheduleProcessingRule ? $scheduleProcessingRule : null;
    }

    public function getAll(): array
    {
        return $this->rules;
    }

    public function count(): int
    {
        return count($this->rules);
    }
}
