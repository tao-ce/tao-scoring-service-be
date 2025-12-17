<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Collection\GroupProcessingRule;
use App\Domain\Collection\ProcessingRules;
use App\Domain\ValueObject\ProcessingRuleInterface;
use App\Domain\ValueObject\ResponseHandler\EngineProcessingRule;
use App\Domain\ValueObject\ResponseHandler\ScheduleProcessingRule;

class ProcessingRulesFactory
{
    /** @var string[] */
    private array $permittedRules;

    public function __construct()
    {
        $this->permittedRules = $this->getPermittedRules();
    }

    private function getPermittedRules(): array
    {
        return [
            EngineProcessingRule::getName() => EngineProcessingRule::class,
            ScheduleProcessingRule::getName() => ScheduleProcessingRule::class,
        ];
    }

    public function createFromArray(array $rules): ProcessingRules
    {
        $processingRules = new ProcessingRules();

        foreach ($rules as $rulesFromArray) {
            $group = $this->createGroupFromArray($rulesFromArray);
            if (0 !== count($group)) {
                $processingRules->add($group);
            }
        }

        return $processingRules;
    }

    private function createGroupFromArray(array $rulesFromArray): GroupProcessingRule
    {
        $groupProcessingRule = new GroupProcessingRule();
        foreach ($rulesFromArray as $name => $value) {
            $processingRule = $this->createRule((string) $name, (string) $value);
            if (null !== $processingRule) {
                $groupProcessingRule->add($processingRule);
            }
        }

        return $groupProcessingRule;
    }

    private function createRule(string $name, string $value): ?ProcessingRuleInterface
    {
        $ruleClass = $this->getClassFromName($name);

        return is_string($ruleClass) ? new $ruleClass($value) : null;
    }

    private function getClassFromName(string $name): ?string
    {
        return $this->permittedRules[$name] ?? null;
    }
}
