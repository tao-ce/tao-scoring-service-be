<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Factory\Exception;

use Exception;

class ScorableItemScoreCollectionFactoryException extends Exception
{
    public static function scorableItemNotFound(string $scorableItemId, string $deliverExecutionId): self
    {
        return new self(
            sprintf(
                'ScorableItem %s not found in DeliveryExecution %s',
                $scorableItemId,
                $deliverExecutionId
            )
        );
    }
}
