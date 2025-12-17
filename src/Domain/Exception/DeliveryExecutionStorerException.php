<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use Throwable;

final class DeliveryExecutionStorerException extends AbstractUnrecoverableMessageException
{
    public static function fromUnableStore(string $tenantId, Throwable $previous, bool $isUnrecoverable = true): self
    {
        return new self(
            sprintf('Unable to store in the database with tenant `%s`', $tenantId),
            $previous->getCode(),
            $previous,
            $isUnrecoverable
        );
    }
}
