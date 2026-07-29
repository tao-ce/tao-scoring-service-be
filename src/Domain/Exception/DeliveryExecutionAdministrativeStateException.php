<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class DeliveryExecutionAdministrativeStateException extends DomainException
{
    public static function fromAdministrativeStateConflict(string $tenantId, string $deliveryExecutionId): self
    {
        return new self(
            sprintf(
                '[T:%s] DeliveryExecution %s was already scored by administrator, and can not be rescored by regular scorer',
                $tenantId,
                $deliveryExecutionId
            )
        );
    }
}
