<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\ItemProcessor;

use App\Domain\Entity\DeliveryExecution;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;
use App\Service\ItemProcessor\DeliveryExecutionItemProcessor;
use App\Service\Score\DeliveryExecutionItemScorer;
use App\Service\Score\DeliveryExecutionScorableItemScheduler;
use App\Service\Score\DeliveryExecutionScorableTestScheduler;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class DeliveryExecutionItemProcessorTest extends TestCase
{
    /** @var DeliveryExecutionItemScorer|MockObject */
    private MockObject $deliveryExecutionItemScorerMock;

    /** @var DeliveryExecution|MockObject */
    private MockObject $deliveryExecutionMock;

    /** @var AssessmentItemCollection|MockObject */
    private MockObject $assessmentItemCollectionMock;

    /** @var MockObject|DeliveryExecutionScorableItemScheduler */
    private MockObject $deliveryExecutionScorableItemSchedulerMock;

    /** @var MockObject|DeliveryExecutionScorableTestScheduler */
    private MockObject $deliveryExecutionScorableTestSchedulerMock;

    private DeliveryExecutionItemProcessor $deliveryExecutionItemProcessor;

    protected function setUp(): void
    {
        $this->deliveryExecutionItemScorerMock = $this->createMock(DeliveryExecutionItemScorer::class);
        $this->deliveryExecutionScorableItemSchedulerMock = $this->createMock(
            DeliveryExecutionScorableItemScheduler::class
        );
        $this->deliveryExecutionScorableTestSchedulerMock = $this->createMock(
            DeliveryExecutionScorableTestScheduler::class
        );

        $this->deliveryExecutionItemProcessor = new DeliveryExecutionItemProcessor(
            $this->deliveryExecutionItemScorerMock,
            $this->deliveryExecutionScorableItemSchedulerMock,
            $this->deliveryExecutionScorableTestSchedulerMock,
        );

        $this->deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $this->assessmentItemCollectionMock = $this->createMock(AssessmentItemCollection::class);
    }

    public function testProcessItems(): void
    {
        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);

        $this->assessmentItemCollectionMock
            ->expects(self::once())
            ->method('getItems')
            ->willReturn([$assessmentItemMock, $assessmentItemMock]);

        $this->deliveryExecutionItemScorerMock
            ->expects(self::exactly(2))
            ->method('score');

        $this->deliveryExecutionScorableItemSchedulerMock
            ->expects(self::exactly(2))
            ->method('schedule');

        $this->deliveryExecutionItemProcessor->processItems(
            'tenant-id',
            $this->deliveryExecutionMock,
            $this->assessmentItemCollectionMock
        );
    }
}
