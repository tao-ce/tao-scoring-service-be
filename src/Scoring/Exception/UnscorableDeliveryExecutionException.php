<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Exception;

use App\Domain\Entity\DeliveryExecution;
use Exception;

class UnscorableDeliveryExecutionException extends Exception
{
    public static function scoringStrategyNotFound(DeliveryExecution $deliveryExecution): self
    {
        return new self(
            sprintf(
                '[T:%s] DeliveryExecution %s cannot be scored by any ScoringStrategy: requested strategy %s',
                $deliveryExecution->getTenantId(),
                $deliveryExecution->getTaoIdentifier(),
                $deliveryExecution->getScoringStrategy()->asString()
            )
        );
    }
}
