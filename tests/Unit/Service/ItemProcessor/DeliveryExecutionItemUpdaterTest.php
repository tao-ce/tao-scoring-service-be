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
use App\Service\ItemProcessor\DeliveryExecutionItemUpdater;
use App\Service\Score\DeliveryExecutionItemScoreUpdater;
use App\Service\Score\DeliveryExecutionScorableItemScheduler;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class DeliveryExecutionItemUpdaterTest extends TestCase
{
    /** @var DeliveryExecutionItemScoreUpdater|MockObject */
    private MockObject $deliveryExecutionItemScoreUpdaterMock;

    /** @var DeliveryExecution|MockObject */
    private MockObject $deliveryExecutionMock;

    /** @var AssessmentItemCollection|MockObject */
    private MockObject $assessmentItemCollectionMock;

    /** @var MockObject|DeliveryExecutionScorableItemScheduler */
    private MockObject $deliveryExecutionScorableItemSchedulerMock;

    /** @var DeliveryExecutionItemUpdater */
    private DeliveryExecutionItemUpdater $deliveryExecutionItemUpdater;

    protected function setUp(): void
    {
        $this->deliveryExecutionItemScoreUpdaterMock = $this->createMock(DeliveryExecutionItemScoreUpdater::class);
        $this->deliveryExecutionScorableItemSchedulerMock = $this->createMock(
            DeliveryExecutionScorableItemScheduler::class
        );
        $this->deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $this->assessmentItemCollectionMock = $this->createMock(AssessmentItemCollection::class);

        $this->deliveryExecutionItemUpdater = new DeliveryExecutionItemUpdater(
            $this->deliveryExecutionItemScoreUpdaterMock,
            $this->deliveryExecutionScorableItemSchedulerMock
        );
    }

    public function testUpdateItems(): void
    {
        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);

        $this->assessmentItemCollectionMock
            ->expects(self::once())
            ->method('getItems')
            ->willReturn([$assessmentItemMock, $assessmentItemMock]);

        $this->deliveryExecutionItemScoreUpdaterMock
            ->expects(self::exactly(2))
            ->method('updateScore');

        $this->deliveryExecutionScorableItemSchedulerMock
            ->expects(self::exactly(2))
            ->method('schedule');

        $this->deliveryExecutionItemUpdater->updateItems(
            'tenant-id',
            $this->deliveryExecutionMock,
            $this->assessmentItemCollectionMock
        );
    }
}
