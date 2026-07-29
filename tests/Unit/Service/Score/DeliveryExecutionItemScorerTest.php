<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Score;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Factory\ScorableItemFactory;
use App\Factory\ScorableTestFactory;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Scoring\Collection\ScoringEnginesCollection;
use App\Scoring\Engine\ScoringEngineInterface;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Service\Score\DeliveryExecutionItemScorer;
use Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

final class DeliveryExecutionItemScorerTest extends TestCase
{
    /** @var ScoringEngineRegistry|MockObject */
    private MockObject $scoringEngineRegistryMock;

    /** @var ScorableItemFactory|MockObject */
    private MockObject $scorableItemFactoryMock;

    /** @var ScorableTestFactory|MockObject */
    private MockObject $scorableTestFactoryMock;

    /** @var LoggerInterface|MockObject */
    private MockObject $loggerMock;

    /** @var DeliveryExecutionItemScorer */
    private DeliveryExecutionItemScorer $deliveryExecutionItemScorer;

    /** @var Tenant|MockObject */
    private MockObject $tenantMock;

    /** @var DeliveryExecution|MockObject */
    private MockObject $deliveryExecutionMock;

    /** @var AssessmentItemInterface|MockObject */
    private MockObject $assessmentItemMock;

    protected function setUp(): void
    {
        $this->scoringEngineRegistryMock = $this->createMock(ScoringEngineRegistry::class);
        $this->scorableItemFactoryMock = $this->createMock(ScorableItemFactory::class);
        $this->scorableTestFactoryMock = $this->createMock(ScorableTestFactory::class);

        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->deliveryExecutionItemScorer = new DeliveryExecutionItemScorer(
            $this->scoringEngineRegistryMock,
            $this->scorableItemFactoryMock,
            $this->scorableTestFactoryMock,
            $this->loggerMock
        );

        $this->deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $this->assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
    }

    public function testScoreLogScoringEngineNotFound(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('TAO-ID');

        $this->assessmentItemMock->method('getIdentifier')->willReturn('ITEM-ID');
        $this->deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getScoringEnginesForItem')
            ->willThrowException(new UnprocessableItemException());

        $this->loggerMock
            ->expects(self::once())
            ->method('warning')
            ->with('[T:TENANT-ID] No scoring engine has been found for an externally scorable item `ITEM-ID` of delivery `TAO-ID`');

        $this->deliveryExecutionItemScorer->score(
            'TENANT-ID',
            $this->deliveryExecutionMock,
            $this->assessmentItemMock
        );
    }

    public function testScoreLogErrorProcessingItem(): void
    {
        $errorMessage = '[T:TENANT-ID] Error during processing item `ITEM-ID` of delivery `TAO-ID`: Error item';

        $this->expectException(UnrecoverableMessageHandlingException::class);
        $this->expectExceptionMessage($errorMessage);

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('TAO-ID');

        $this->assessmentItemMock->method('getIdentifier')->willReturn('ITEM-ID');
        $this->deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getScoringEnginesForItem')
            ->willThrowException(new Exception('Error item'));

        $this->loggerMock
            ->expects(self::once())
            ->method('error')
            ->with($errorMessage);

        $this->deliveryExecutionItemScorer->score(
            'TENANT-ID',
            $this->deliveryExecutionMock,
            $this->assessmentItemMock
        );
    }

    public function testScore(): void
    {
        $scorableItem = new ScorableItem('ITEM-ID');

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('TAO-ID');

        $this->assessmentItemMock->method('getIdentifier')->willReturn('ITEM-ID');
        $this->deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);
        $this->deliveryExecutionMock
            ->expects(self::once())
            ->method('addScorableItem')
            ->with($scorableItem);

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

        $this->scorableItemFactoryMock
            ->expects(self::once())
            ->method('createFromItem')
            ->willReturn($scorableItem);

        $this->deliveryExecutionItemScorer->score(
            'TENANT-ID',
            $this->deliveryExecutionMock,
            $this->assessmentItemMock
        );
    }
}
