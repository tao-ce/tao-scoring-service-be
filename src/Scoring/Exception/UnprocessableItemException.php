<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Exception;

use Exception;

class UnprocessableItemException extends Exception
{
    public static function scoringEngineNotFound(string $qtiIdentifier): self
    {
        return new self(
            sprintf(
                'The following item cannot be processed by any Scoring Engine: %s',
                $qtiIdentifier
            )
        );
    }
}
