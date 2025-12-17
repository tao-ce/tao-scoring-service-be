<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class TenantNotFoundException extends DomainException
{
    public static function fromGetByTenantId(string $tenantId): self
    {
        return new self(
            sprintf('Tenant with identifier "%s" does not exist', $tenantId)
        );
    }
}
