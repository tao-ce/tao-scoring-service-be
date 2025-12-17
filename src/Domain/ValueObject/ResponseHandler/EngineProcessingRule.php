<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\ValueObject\ResponseHandler;

use App\Domain\Entity\ResponseHandler;
use App\Domain\ValueObject\ProcessingRuleInterface;
use InvalidArgumentException;

class EngineProcessingRule implements ProcessingRuleInterface
{
    private const ENGINE_MANUAL = 'manual';
    private const ENGINE_HBL = 'hbl';
    private const ENGINE_ANY = ResponseHandler::MATCH_ALL_PATTERN;
    private const AVAILABLE_VALUES = [
        self::ENGINE_MANUAL,
        self::ENGINE_HBL,
        self::ENGINE_ANY
    ];

    private string $value;

    public function __construct(string $value)
    {
        $this->setValue($value);
    }

    public static function getName(): string
    {
        return 'engine';
    }

    private function setValue(string $value): void
    {
        if (false === in_array($value, self::AVAILABLE_VALUES, true)) {
            throw new InvalidArgumentException(
                sprintf('Value not valid for class %s', self::class)
            );
        }

        $this->value = $value;
    }

    public function isValueManual(): bool
    {
        return $this->isValue(self::ENGINE_MANUAL);
    }

    public function isValueHbl(): bool
    {
        return $this->isValue(self::ENGINE_HBL);
    }

    public function isValueAny(): bool
    {
        return $this->isValue(self::ENGINE_ANY);
    }

    private function isValue(string $value): bool
    {
        return $value === $this->getValue();
    }

    public function getValue(): string
    {
        return $this->value;
    }
}
