<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\Delivery;

final class DeliveryFactory
{
    public function createDelivery(
        string $taoIdentifier,
        string $testTitle,
        string $testQtiIdentifier,
        string $tenantId,
        ?string $defaultLocale,
    ): Delivery {
        return new Delivery(
            $taoIdentifier,
            $testTitle,
            $testQtiIdentifier,
            $tenantId,
            $defaultLocale,
        );
    }
}
