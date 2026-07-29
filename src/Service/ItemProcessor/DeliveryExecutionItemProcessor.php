<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ItemProcessor;

use App\Domain\Entity\DeliveryExecution;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;
use App\Qti\AssessmentTest\Collection\AssessmentOutcomeDeclarationCollection;
use App\Service\Score\DeliveryExecutionItemScorer;
use App\Service\Score\DeliveryExecutionScorableItemScheduler;
use App\Service\Score\DeliveryExecutionScorableTestScheduler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

class DeliveryExecutionItemProcessor
{
    public function __construct(
        private readonly DeliveryExecutionItemScorer $deliveryExecutionItemScorer,
        private readonly DeliveryExecutionScorableItemScheduler $deliveryExecutionScorableItemScheduler,
        private readonly DeliveryExecutionScorableTestScheduler $deliveryExecutionScorableTestScheduler,
    ) { }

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

    /**
     * @throws UnrecoverableMessageHandlingException
     */
    public function processTest(
        string $tenantId,
        DeliveryExecution $deliveryExecution,
        AssessmentTestInterface $assessmentTest
    ): void {

        $this->scoreTest($tenantId, $deliveryExecution, $assessmentTest);
    }

    private function score(
        string $tenantId,
        DeliveryExecution $deliveryExecution,
        AssessmentItemInterface $item
    ): void {
        $this->deliveryExecutionItemScorer->score($tenantId, $deliveryExecution, $item);
        $this->deliveryExecutionScorableItemScheduler->schedule($deliveryExecution, $item);
    }

    private function scoreTest(
        string $tenantId,
        DeliveryExecution $deliveryExecution,
        AssessmentTestInterface $assessmentTest): void {
        $this->deliveryExecutionItemScorer->scoreTest($tenantId, $deliveryExecution, $assessmentTest);
        $this->deliveryExecutionScorableTestScheduler->schedule($deliveryExecution, $assessmentTest);
    }
}
