<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Exception;

use Exception;

class AssessmentTestCollectionException extends Exception
{
    public static function fromMissingDefaultTest(): self
    {
        return new self('Default Test is not set in the AssessmentTestCollection');
    }
}
