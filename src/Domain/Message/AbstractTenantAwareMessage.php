<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Message;

use App\Event\Exception\EventHandlingException;

abstract class AbstractTenantAwareMessage
{
    /** @var string */
    private $tenantId;

    public function __construct(string $tenantId)
    {
        if (empty($tenantId)) {
            throw new EventHandlingException('Tenant ID cannot be empty');
        }

        $this->tenantId = $tenantId;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }
}
