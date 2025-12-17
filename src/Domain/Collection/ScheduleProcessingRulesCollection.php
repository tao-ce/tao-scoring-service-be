<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Collection;

use App\Domain\ValueObject\ResponseHandler\ScheduleProcessingRule;

class ScheduleProcessingRulesCollection
{
    /** @var ScheduleProcessingRule|null[] */
    private array $rules = [];

    public function set(string $key, ?ScheduleProcessingRule $rule): void
    {
        $this->rules[$key] = $rule;
    }
    public function getAll(): array
    {
        return $this->rules;
    }
}
