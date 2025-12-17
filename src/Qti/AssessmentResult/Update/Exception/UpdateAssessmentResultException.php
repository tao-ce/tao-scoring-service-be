<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Exception;

use RuntimeException;

class UpdateAssessmentResultException extends RuntimeException
{
    public static function onScorableItemNotFoundByIdentifier(string $itemId): self
    {
        return new self(sprintf('Scorable item with ID "%s" is not found', $itemId));
    }

    public static function onItemResultNotFoundByIdentifier(string $itemId): self
    {
        return new self(sprintf('Item result with ID "%s" is not found', $itemId));
    }
}
