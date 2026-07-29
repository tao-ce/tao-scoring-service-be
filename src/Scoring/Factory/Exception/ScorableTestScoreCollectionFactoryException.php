<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Factory\Exception;

use Exception;

class ScorableTestScoreCollectionFactoryException extends Exception
{
    public static function scorableTestNotFound(string $scorableTestId, string $deliverExecutionId): self
    {
        return new self(
            sprintf(
                'ScorableTest %s not found in DeliveryExecution %s',
                $scorableTestId,
                $deliverExecutionId
            )
        );
    }

    public static function scorableTestIdNotMatching(string $scorableTestId, string $deliverExecutionId): self
    {
        return new self(
            sprintf(
                'Requested identifier %s does not match identifier of ScorableTest found in DeliveryExecution %s',
                $scorableTestId,
                $deliverExecutionId
            )
        );
    }
}
