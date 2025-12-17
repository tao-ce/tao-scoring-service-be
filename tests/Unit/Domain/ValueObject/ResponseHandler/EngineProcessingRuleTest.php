<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\ValueObject\ResponseHandler;

use App\Domain\ValueObject\ResponseHandler\EngineProcessingRule;
use PHPUnit\Framework\TestCase;

final class EngineProcessingRuleTest extends TestCase
{
    public function testCreateWithWrongValue(): void
    {
        $this->expectExceptionMessage('Value not valid for class App\Domain\ValueObject\ResponseHandler\EngineProcessingRule');

        new EngineProcessingRule('invalid_value');
    }

    public function testIsValueManualReturnTrue(): void
    {
        $engineProcessingRule = new EngineProcessingRule('manual');

        self::assertTrue($engineProcessingRule->isValueManual());
    }

    public function testIsValueManualReturnFalse(): void
    {
        $engineProcessingRule = new EngineProcessingRule('*');

        self::assertFalse($engineProcessingRule->isValueManual());
    }

    public function testIsValueHblReturnTrue(): void
    {
        $engineProcessingRule = new EngineProcessingRule('hbl');

        self::assertTrue($engineProcessingRule->isValueHbl());
    }

    public function testIsValueHblReturnFalse(): void
    {
        $engineProcessingRule = new EngineProcessingRule('*');

        self::assertFalse($engineProcessingRule->isValueHbl());
    }

    public function testIsValueAnyReturnTrue(): void
    {
        $engineProcessingRule = new EngineProcessingRule('*');

        self::assertTrue($engineProcessingRule->isValueAny());
    }

    public function testIsValueAnyReturnFalse(): void
    {
        $engineProcessingRule = new EngineProcessingRule('manual');

        self::assertFalse($engineProcessingRule->isValueAny());
    }
}
