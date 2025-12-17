<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Collection;

use App\Domain\Collection\GroupProcessingRule;
use App\Domain\ValueObject\ResponseHandler\EngineProcessingRule;
use App\Domain\ValueObject\ResponseHandler\ScheduleProcessingRule;
use PHPUnit\Framework\TestCase;

final class GroupProcessingRuleTest extends TestCase
{
    public function testGetAll(): void
    {
        $groupProcessingRule = new GroupProcessingRule(
            [
                new EngineProcessingRule('manual'),
                new EngineProcessingRule('*')
            ]
        );

        self::assertCount(1, $groupProcessingRule->getAll());
    }

    public function testCount(): void
    {
        $groupProcessingRule = new GroupProcessingRule(
            [
                new EngineProcessingRule('manual'),
                new EngineProcessingRule('*')
            ]
        );

        self::assertSame(1, $groupProcessingRule->count());
    }

    public function testGetEngineProcessingRuleReturnTrue(): void
    {
        $groupProcessingRule = new GroupProcessingRule([new EngineProcessingRule('*')]);

        self::assertTrue($groupProcessingRule->hasEngineProcessingRule());
    }

    public function testGetEngineProcessingRuleReturnFalse(): void
    {
        $groupProcessingRule = new GroupProcessingRule();

        self::assertFalse($groupProcessingRule->hasEngineProcessingRule());
    }

    public function testGetEngineProcessingRule(): void
    {
        $groupProcessingRule = new GroupProcessingRule([new EngineProcessingRule('manual')]);

        self::assertNotNull($groupProcessingRule->getEngineProcessingRule());
    }

    public function testGetScheduleProcessingRule(): void
    {
        $groupProcessingRule = new GroupProcessingRule([new ScheduleProcessingRule('* * * * *')]);

        self::assertNotNull($groupProcessingRule->getScheduleProcessingRule());
    }
}
