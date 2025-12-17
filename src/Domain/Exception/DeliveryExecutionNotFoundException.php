<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class DeliveryExecutionNotFoundException extends DomainException
{
    public static function fromFindByTaoIdentifier(
        string $taoIdentifier,
        string $tenantId
    ): self {
        return new self(
            sprintf(
                'Delivery execution with TAO identifier "%s" does not exist at tenant "%s"',
                $taoIdentifier,
                $tenantId
            )
        );
    }

    public static function fromFindById(
        int $id,
        string $tenantId
    ): self {
        return new self(
            sprintf(
                'Delivery execution with ID "%d" does not exist at tenant "%s"',
                $id,
                $tenantId
            )
        );
    }

    public static function unableToFindDeliveryExecution(int $deliveryExecutionId): self
    {
        return new self(
            sprintf(
                'Unable to find Delivery Execution with ID `%d`',
                $deliveryExecutionId
            )
        );
    }
}
