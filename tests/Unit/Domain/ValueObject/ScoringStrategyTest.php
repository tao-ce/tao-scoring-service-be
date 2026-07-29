<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\ValueObject;

use App\Domain\Exception\ScoringStrategyException;
use App\Domain\ValueObject\ScoringStrategy;
use PHPUnit\Framework\TestCase;

class ScoringStrategyTest extends TestCase
{
    /**
     * @dataProvider invalidDataProvider
     */
    public function testTaskTypeThrowsExceptionAtInvalidData(string $scoringStrategy, string $expectedErrorMessage): void
    {
        $this->expectException(ScoringStrategyException::class);
        $this->expectExceptionMessage($expectedErrorMessage);

        ScoringStrategy::fromString($scoringStrategy);
    }

    public function invalidDataProvider(): array
    {
        return [
            ['', 'ScoringStrategy cannot be empty'],
            ['foo', 'ScoringStrategy `foo` is invalid'],
        ];
    }

    /**
     * @dataProvider validDataProvider
     */
    public function testTaskTypeForExpectedStringRepresentation(ScoringStrategy $scoringStrategy, $expectedStringRepresentation): void
    {
        self::assertSame($expectedStringRepresentation, $scoringStrategy->asString());
    }

    public function validDataProvider(): array
    {
        return [
            [ScoringStrategy::fromString('simple'), 'simple'],
            [ScoringStrategy::fromString('tripleBlind'), 'tripleBlind'],
        ];
    }

    public function testScoringStrategyEqualsTo(): void
    {
        self::assertTrue(ScoringStrategy::fromString('simple')
            ->equalsTo(ScoringStrategy::fromString('simple')));

        self::assertTrue(ScoringStrategy::fromString('tripleBlind')
            ->equalsTo(ScoringStrategy::fromString('tripleBlind')));

        self::assertFalse(ScoringStrategy::fromString('simple')
            ->equalsTo(ScoringStrategy::fromString('tripleBlind')));

        self::assertFalse(ScoringStrategy::fromString('tripleBlind')
            ->equalsTo(ScoringStrategy::fromString('simple')));
    }

    public function testDefaultScoringStrategy(): void
    {
        self::assertTrue(ScoringStrategy::fromString('simple')
            ->equalsTo(ScoringStrategy::getDefaultScoringStrategy()));
    }
}
