<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Collection;

use App\Domain\Collection\GroupProcessingRule;
use App\Domain\Collection\ProcessingRules;
use App\Domain\ValueObject\ResponseHandler\EngineProcessingRule;
use PHPUnit\Framework\TestCase;

final class ProcessingRulesTest extends TestCase
{
    public function testGetAll(): void
    {
        $processingRules = new ProcessingRules(
            [
                new GroupProcessingRule(),
                new GroupProcessingRule()
            ]
        );

        self::assertCount(2, $processingRules->getAll());
    }

    public function testHasEngineProcessingRulesReturnTrue(): void
    {
        $processingRules = new ProcessingRules([
            new GroupProcessingRule([
                new EngineProcessingRule('*')
            ])
        ]);

        self::assertTrue($processingRules->hasEngineProcessingRules());
    }

    public function testHasEngineProcessingRulesReturnFalse(): void
    {
        $processingRules = new ProcessingRules([]);

        self::assertFalse($processingRules->hasEngineProcessingRules());
    }

    public function testIsEmptyReturnFalse(): void
    {
        $processingRules = new ProcessingRules(
            [
                new GroupProcessingRule(),
                new GroupProcessingRule()
            ]
        );

        self::assertFalse($processingRules->isEmpty());
    }

    public function testIsEmptyReturnTrue(): void
    {
        $processingRules = new ProcessingRules();

        self::assertTrue($processingRules->isEmpty());
    }
}
