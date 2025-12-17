<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Message\Event;

use App\Domain\Message\AbstractTenantAwareMessage;

abstract class DeliveryExecutionSubmittedEvent extends AbstractTenantAwareMessage
{
    private int $deliveryExecutionId;

    public function __construct(string $tenantId, int $deliveryExecutionId)
    {
        parent::__construct($tenantId);

        $this->deliveryExecutionId = $deliveryExecutionId;
    }

    public function getDeliveryExecutionId(): int
    {
        return $this->deliveryExecutionId;
    }
}
