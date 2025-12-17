<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class DeliveryExecutionIsRecalculatedException extends DomainException
{
    public static function fromDeliveryIsBeingRecalculated(string $tenantId, string $deliveryExecutionId): self
    {
        return new self(
            sprintf(
                '[T:%s] DeliveryExecution %s is being recalculated and is locked',
                $tenantId,
                $deliveryExecutionId
            )
        );
    }
}
