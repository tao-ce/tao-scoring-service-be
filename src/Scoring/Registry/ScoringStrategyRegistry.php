<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Registry;

use App\Domain\Entity\DeliveryExecution;
use App\Scoring\Exception\UnscorableDeliveryExecutionException;
use App\Scoring\Strategy\ScoringStrategyInterface;

class ScoringStrategyRegistry
{
    public function __construct(
        private readonly iterable $scoringStrategies = []
    )
    { }

    /**
     * @throws UnscorableDeliveryExecutionException
     */
    public function getScoringStrategyForDeliveryExecution(DeliveryExecution $deliveryExecution): ScoringStrategyInterface
    {
        foreach ($this->scoringStrategies as $scoringStrategy) {
            if ($scoringStrategy->supports($deliveryExecution)) {
                return $scoringStrategy;
            }
        }

        throw UnscorableDeliveryExecutionException::scoringStrategyNotFound($deliveryExecution);
    }

    /**
     * @returns ScoringStrategyInterface[]
     */
    public function getAvailableScoringStrategies(): array
    {
        $result = [];

        foreach ($this->scoringStrategies as $scoringStrategy) {
            $result[$scoringStrategy->getName()] = $scoringStrategy;
        }

        return $result;
    }
}
