<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Message\Event;

use App\Domain\Message\AbstractTenantAwareMessage;

final class DeliveryExecutionRescoredEvent extends AbstractTenantAwareMessage
{
    private int $taoDeliveryExecutionId;

    public function __construct(string $tenantId, int $taoDeliveryExecutionId)
    {
        parent::__construct($tenantId);

        $this->taoDeliveryExecutionId = $taoDeliveryExecutionId;
    }

    public function getTaoDeliveryExecutionId(): int
    {
        return $this->taoDeliveryExecutionId;
    }
}
