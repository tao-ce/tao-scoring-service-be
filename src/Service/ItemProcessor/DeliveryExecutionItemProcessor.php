<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ItemProcessor;

use App\Domain\Entity\DeliveryExecution;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;
use App\Service\Score\DeliveryExecutionItemScorer;
use App\Service\Score\DeliveryExecutionScorableItemScheduler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

class DeliveryExecutionItemProcessor
{
    private DeliveryExecutionItemScorer $deliveryExecutionItemScorer;
    private DeliveryExecutionScorableItemScheduler $deliveryExecutionScorableItemScheduler;

    public function __construct(
        DeliveryExecutionItemScorer $deliveryExecutionItemScorer,
        DeliveryExecutionScorableItemScheduler $deliveryExecutionScorableItemScheduler
    ) {
        $this->deliveryExecutionItemScorer = $deliveryExecutionItemScorer;
        $this->deliveryExecutionScorableItemScheduler = $deliveryExecutionScorableItemScheduler;
    }

    /**
     * @throws UnrecoverableMessageHandlingException
     */
    public function processItems(
        string $tenantId,
        DeliveryExecution $deliveryExecution,
        AssessmentItemCollection $itemCollection
    ): void {
        foreach ($itemCollection->getItems() as $item) {
            $this->score($tenantId, $deliveryExecution, $item);
        }
    }

    private function score(
        string $tenantId,
        DeliveryExecution $deliveryExecution,
        AssessmentItemInterface $item
    ): void {
        $this->deliveryExecutionItemScorer->score($tenantId, $deliveryExecution, $item);
        $this->deliveryExecutionScorableItemScheduler->schedule($deliveryExecution, $item);
    }
}
