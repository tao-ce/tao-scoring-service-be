<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Exception;

use RuntimeException;

class ScoringEngineNotFoundException extends RuntimeException
{
    public static function unableToFindScoringEngine(string $engineName): self
    {
        return new self(sprintf('Unable to find %s scoring engine', $engineName));
    }
}
