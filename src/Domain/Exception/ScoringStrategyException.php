<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class ScoringStrategyException extends DomainException
{
    public static function empty(): self
    {
        return new self('ScoringStrategy cannot be empty');
    }

    public static function invalid(string $type): self
    {
        return new self(sprintf('ScoringStrategy `%s` is invalid', $type));
    }
}
