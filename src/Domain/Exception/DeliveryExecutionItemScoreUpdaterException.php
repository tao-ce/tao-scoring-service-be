<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;
use Throwable;

final class DeliveryExecutionItemScoreUpdaterException extends DomainException
{
    public static function fromUnableScoreItem(
        string $itemId,
        string $tenantId,
        string $taoDeliveryId,
        Throwable $previous
    ): self {
        return new self(
            sprintf(
                'Unable to score item `%s` of delivery `%s` with tenant `%s`',
                $itemId,
                $tenantId,
                $taoDeliveryId
            ),
            $previous->getCode(),
            $previous
        );
    }
}
