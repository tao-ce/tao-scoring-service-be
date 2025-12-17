<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Score;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\DeliveryExecutionItemScoreUpdaterException;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Repository\ScorableItemRepository;
use App\Scoring\Collection\ScoringEnginesCollection;
use App\Scoring\Engine\ScoringEngineInterface;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Service\Score\DeliveryExecutionItemScoreUpdater;
use Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class DeliveryExecutionItemScoreUpdaterTest extends TestCase
{
    /** @var ScorableItemRepository|MockObject */
    private MockObject $scorableItemRepositoryMock;

    /** @var ScoringEngineRegistry|MockObject */
    private MockObject $scoringEngineRegistryMock;

    /** @var LoggerInterface|MockObject */
    private MockObject $loggerMock;

    /** @var DeliveryExecution|MockObject */
    private MockObject $deliveryExecutionMock;

    /** @var AssessmentItemInterface|MockObject */
    private MockObject $assessmentItemMock;

    /** @var Delivery|MockObject */
    private MockObject $deliveryMock;

    private DeliveryExecutionItemScoreUpdater $deliveryExecutionItemScoreUpdater;

    protected function setUp(): void
    {
        $this->scorableItemRepositoryMock = $this->createMock(ScorableItemRepository::class);
        $this->scoringEngineRegistryMock = $this->createMock(ScoringEngineRegistry::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $this->assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $this->deliveryMock = $this->createMock(Delivery::class);

        $this->deliveryExecutionItemScoreUpdater = new DeliveryExecutionItemScoreUpdater(
            $this->scorableItemRepositoryMock,
            $this->scoringEngineRegistryMock,
            $this->loggerMock
        );
    }

    public function testUpdateScoreLogScoringEngineNotFound(): void
    {
        $this->deliveryMock->method('getTaoIdentifier')->willReturn('TAO-ID');
        $this->assessmentItemMock->method('getIdentifier')->willReturn('ITEM-ID');
        $this->deliveryExecutionMock->method('getDelivery')->willReturn($this->deliveryMock);

        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getScoringEnginesForItem')
            ->willThrowException(new UnprocessableItemException());

        $this->loggerMock
            ->expects(self::once())
            ->method('warning')
            ->with('[T:TENANT-ID] No scoring engine has been found for an externally scorable item `ITEM-ID` of delivery `TAO-ID`');

        $this->deliveryExecutionItemScoreUpdater->updateScore(
            'TENANT-ID',
            $this->deliveryExecutionMock,
            $this->assessmentItemMock
        );
    }

    public function testUpdateScoreLogErrorProcessingItem(): void
    {
        $this->expectException(DeliveryExecutionItemScoreUpdaterException::class);
        $this->expectExceptionMessage('Unable to score item `ITEM-ID` of delivery `TENANT-ID` with tenant `TAO-ID`');

        $this->deliveryMock->method('getTaoIdentifier')->willReturn('TAO-ID');
        $this->assessmentItemMock->method('getIdentifier')->willReturn('ITEM-ID');
        $this->deliveryExecutionMock->method('getDelivery')->willReturn($this->deliveryMock);

        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getScoringEnginesForItem')
            ->willThrowException(new Exception('Error item'));

        $this->loggerMock
            ->expects(self::once())
            ->method('error')
            ->with('[T:TENANT-ID] Error during processing item `ITEM-ID` of delivery `TAO-ID`: Error item');

        $this->deliveryExecutionItemScoreUpdater->updateScore(
            'TENANT-ID',
            $this->deliveryExecutionMock,
            $this->assessmentItemMock
        );
    }

    public function testScore(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('TAO-ID');

        $this->assessmentItemMock->method('getIdentifier')->willReturn('ITEM-ID');
        $this->deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        $scoringEngineMock = $this->createMock(ScoringEngineInterface::class);

        $scoringEnginesCollectionMock = $this->createMock(ScoringEnginesCollection::class);
        $scoringEnginesCollectionMock->method('getAll')->willReturn([$scoringEngineMock]);

        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getScoringEnginesForItem')
            ->willReturn($scoringEnginesCollectionMock);

        $this->loggerMock
            ->expects(self::once())
            ->method('info')
            ->with(
                sprintf('[T:TENANT-ID] Item `ITEM-ID` will be scored by `%s`', get_class($scoringEngineMock))
            );

        $this->deliveryExecutionItemScoreUpdater->updateScore(
            'TENANT-ID',
            $this->deliveryExecutionMock,
            $this->assessmentItemMock
        );
    }
}
