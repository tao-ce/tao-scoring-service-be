<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;

class DeliveryExecutionFactory
{
    public function createDeliveryExecution(
        string $taoIdentifier,
        string $taoTestTakerIdentifier,
        string $assessmentResultPath,
        Delivery $delivery,
        ?string $taoTestTakerGroupIdentifier = null,
        ?string $ltiClientId = null,
        ?string $ltiPlatformIssuer = null,
        ?array $ltiAgsClaim = [],
        ?int $attempt = 1,
        ?bool $current = true,
        ?string $locale = null,
        bool $isItemLevelScorable = true,
        bool $isTestLevelScorable = false,
    ): DeliveryExecution {
        $deliveryExecution = new DeliveryExecution(
            $taoIdentifier,
            $taoTestTakerIdentifier,
            $assessmentResultPath,
            $delivery,
            $ltiClientId,
            $ltiPlatformIssuer,
            $ltiAgsClaim,
            $attempt,
            $current,
            $locale,
            $isItemLevelScorable,
            $isTestLevelScorable
        );

        if ($taoTestTakerGroupIdentifier) {
            $deliveryExecution->setTaoTestTakerGroupIdentifier($taoTestTakerGroupIdentifier);
        }

        return $deliveryExecution;
    }
}
