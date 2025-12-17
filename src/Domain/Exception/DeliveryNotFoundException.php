<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

class DeliveryNotFoundException extends AbstractUnrecoverableMessageException
{
    public static function fromFindByTaoIdentifier(
        string $taoDeliveryId,
        string $tenantId
    ): self {
        return new self(
            sprintf(
                'Delivery with ID `%s` does not exist at tenant `%s`',
                $taoDeliveryId,
                $tenantId
            ),
            0
        );
    }
}
