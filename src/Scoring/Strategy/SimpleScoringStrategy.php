<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Strategy;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\ValueObject\ScoringStrategy;
use Doctrine\ORM\Exception\ORMException;

class SimpleScoringStrategy extends AbstractScoringStrategy
{
    public function getName(): string
    {
        return ScoringStrategy::STRATEGY_SIMPLE;
    }

    /**
     * @throws ORMException
     */
    public function run(DeliveryExecution $deliveryExecution): void
    {
        $scorableItemsSubmissions = $this->getScorableItemsSubmissionsForDeliveryExecution($deliveryExecution);
        $this->scoreScorableItems($scorableItemsSubmissions);
    }

    private function getScorableItemsSubmissionsForDeliveryExecution(DeliveryExecution $deliveryExecution): array
    {
        $scorableItemsSubmissions =  $this->scorableItemSubmissionRepository
            ->findNewestScorableItemsSubmissions($deliveryExecution->getScorableItems());

        $this->logger->debug(
            sprintf(
                '[T:%s] For DeliveryExecution %s with %s ScorableItems found %s ScorableItemsSubmissions',
                $deliveryExecution->getTenantId(),
                $deliveryExecution->getTaoIdentifier(),
                $deliveryExecution->getScorableItems()->count(),
                count($scorableItemsSubmissions)
            )
        );

        return $scorableItemsSubmissions;
    }
}