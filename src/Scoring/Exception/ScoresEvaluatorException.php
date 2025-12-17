<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Exception;

use Exception;

class ScoresEvaluatorException extends Exception
{
    public static function noMatchingScoresFound(array $scorersIds): self
    {
        return new self(
            sprintf(
                'No matching scores found for scorers: [%s]',
                implode(',', $scorersIds),
            )
        );
    }
}
