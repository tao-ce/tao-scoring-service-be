<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Exception\ScoringStrategyException;

final readonly class ScoringStrategy
{
    public const STRATEGY_SIMPLE = 'simpleScoringStrategy';
    public const STRATEGY_3_BLIND = 'threeBlindScoringStrategy';

    private string $scoringStrategy;

    private function __construct(string $scoringStrategy)
    {
        if ('' === $scoringStrategy) {
            throw ScoringStrategyException::empty();
        }

        if (!in_array($scoringStrategy, self::getAvailableScoringStrategies(), true)) {
            throw ScoringStrategyException::invalid($scoringStrategy);
        }

        $this->scoringStrategy = $scoringStrategy;
    }

    public static function getAvailableScoringStrategies(): array
    {
        return [
            self::STRATEGY_SIMPLE,
            self::STRATEGY_3_BLIND,
        ];
    }
    public static function getDefaultScoringStrategy(): self
    {
        return new self(self::STRATEGY_SIMPLE);
    }

    public static function fromString(string $scoringStrategy): self
    {
        return new self($scoringStrategy);
    }

    public function asString(): string
    {
        return $this->scoringStrategy;
    }

    public function equalsTo(self $other): bool
    {
        return $this->scoringStrategy === $other->asString();
    }
}
