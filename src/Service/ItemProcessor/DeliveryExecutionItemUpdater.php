<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ItemProcessor;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\DeliveryExecutionItemUpdaterException;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;
use App\Service\Score\DeliveryExecutionItemScoreUpdater;
use App\Service\Score\DeliveryExecutionScorableItemScheduler;

class DeliveryExecutionItemUpdater
{
    private DeliveryExecutionItemScoreUpdater $deliveryExecutionItemScoreUpdater;
    private DeliveryExecutionScorableItemScheduler $deliveryExecutionScorableItemScheduler;

    public function __construct(
        DeliveryExecutionItemScoreUpdater $deliveryExecutionItemScoreUpdater,
        DeliveryExecutionScorableItemScheduler $deliveryExecutionScorableItemScheduler
    ) {
        $this->deliveryExecutionItemScoreUpdater = $deliveryExecutionItemScoreUpdater;
        $this->deliveryExecutionScorableItemScheduler = $deliveryExecutionScorableItemScheduler;
    }

    /**
     * @throws DeliveryExecutionItemUpdaterException
     */
    public function updateItems(
        string $tenantId,
        DeliveryExecution $deliveryExecution,
        AssessmentItemCollection $itemCollection
    ): void {
        foreach ($itemCollection->getItems() as $item) {
            $this->updateScore($tenantId, $deliveryExecution, $item);
        }
    }

    private function updateScore(
        string $tenantId,
        DeliveryExecution $deliveryExecution,
        AssessmentItemInterface $item
    ): void {
        $this->deliveryExecutionItemScoreUpdater->updateScore($tenantId, $deliveryExecution, $item);
        $this->deliveryExecutionScorableItemScheduler->schedule($deliveryExecution, $item);
    }
}
