<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentTest;

use App\Domain\Entity\Delivery;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\AssessmentTestProcessor;
use App\Qti\AssessmentTest\Collection\AssessmentTestCollection;
use App\Scoring\Collection\ScoringEnginesCollection;
use App\Scoring\Engine\ScoringEngineInterface;
use App\Scoring\Exception\ScoringEngineRecoverableException;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Flusher\ScoringEnginesFlusher;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Service\Delivery\DeliveryUpdater;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class AssessmentTestProcessorTest extends TestCase
{
    private const TENANT_ID = 'tenant-1';
    private const TAO_DELIVERY_IDENTIFIER = 'taoDeliveryId';
    private const TAO_TEST_IDENTIFIER = 'taoTestId';
    private const TEST_TITLE = 'testTitle';
    private const TEST_QTI_IDENTIFIER = 'testQtiIdentifier';
    private const ITEM_QTI_IDENTIFIER = 'itemQtiIdentifier';

    /** @var Delivery|MockObject */
    private Delivery $deliveryMock;

    /** @var ScoringEngineRegistry|MockObject */
    private ScoringEngineRegistry $scoringEngineRegistryMock;
    
    /** @var ScoringEnginesFlusher|MockObject */
    private ScoringEnginesFlusher $scoringEnginesFlusherMock;

    /** @var DeliveryUpdater|MockObject */
    private DeliveryUpdater $deliveryUpdaterMock;

    /** @var LoggerInterface|MockObject */
    private LoggerInterface $loggerMock;

    private AssessmentTestProcessor $subject;

    protected function setUp(): void
    {
        $this->deliveryMock = $this->createMock(Delivery::class);
        $this->deliveryMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $this->deliveryMock->method('getTaoIdentifier')->willReturn(self::TAO_DELIVERY_IDENTIFIER);

        $this->deliveryUpdaterMock = $this->createMock(DeliveryUpdater::class);

        $this->scoringEngineRegistryMock = $this->createMock(ScoringEngineRegistry::class);
        $this->scoringEnginesFlusherMock = $this->createMock(ScoringEnginesFlusher::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new AssessmentTestProcessor(
            $this->scoringEngineRegistryMock,
            $this->scoringEnginesFlusherMock,
            $this->deliveryUpdaterMock,
            $this->loggerMock
        );
    }

    public function testProcess(): void
    {
        $itemIds = ['item-1', 'item-2'];

        $defaultTestMock = $this->createTestMock($itemIds);
        $testCollectionMock = $this->createMock(AssessmentTestCollection::class);

        $testCollectionMock
            ->expects(self::once())
            ->method('getTests')
            ->willReturn(['default' => $defaultTestMock]);

        $scoringEngine = $this->createMock(ScoringEngineInterface::class);
        $scoringEngine
            ->expects(self::exactly(count($itemIds)))
            ->method('deliver')
            ->with(
                self::isInstanceOf(Delivery::class),
                self::isInstanceOf(AssessmentItemInterface::class)
            );

        $scoringEnginesCollectionMock = $this->createMock(ScoringEnginesCollection::class);
        $scoringEnginesCollectionMock
            ->method('getAll')
            ->willReturn([$scoringEngine]);

        $this->scoringEngineRegistryMock
            ->expects(self::exactly(count($itemIds)))
            ->method('getScoringEnginesForItem')
            ->willReturn($scoringEnginesCollectionMock);

        $this->scoringEnginesFlusherMock
            ->expects(self::once())
            ->method('flushDeliveries');

        $this->subject->process(
            $testCollectionMock,
            $this->deliveryMock
        );
    }

    public function testHandlingNotTerminatedIfNoScoringEngineFoundForParticularItem(): void
    {
        $itemIds = ['item-1', 'item-2'];

        $defaultTestMock = $this->createTestMock($itemIds);
        $testCollectionMock = $this->createMock(AssessmentTestCollection::class);

        $testCollectionMock
            ->expects(self::once())
            ->method('getTests')
            ->willReturn(['default' => $defaultTestMock]);

        $scoringEngine = $this->createMock(ScoringEngineInterface::class);
        $scoringEngine
            ->expects(self::never())
            ->method('deliver');

        $this->scoringEngineRegistryMock
            ->expects(self::exactly(count($itemIds)))
            ->method('getScoringEnginesForItem')
            ->willThrowException(new UnprocessableItemException());
    
        $this->scoringEnginesFlusherMock
            ->expects(self::once())
            ->method('flushDeliveries');

        $this->subject->process(
            $testCollectionMock,
            $this->deliveryMock
        );
    }

    public function testHandlingNotTerminatedOnRecoverableScoringEngineException(): void
    {
        $exceptionMessage = 'we have to give it one more try';
        $this->expectException(ScoringEngineRecoverableException::class);
        $this->expectExceptionMessage($exceptionMessage);

        $itemIds = ['item-1', 'item-2'];

        $defaultTestMock = $this->createTestMock($itemIds);
        $testCollectionMock = $this->createMock(AssessmentTestCollection::class);

        $testCollectionMock
            ->expects(self::once())
            ->method('getTests')
            ->willReturn(['default' => $defaultTestMock]);

        $scoringEngine = $this->createMock(ScoringEngineInterface::class);
        $scoringEngine
            ->expects(self::exactly(count($itemIds)))
            ->method('deliver')
            ->with(
                self::isInstanceOf(Delivery::class),
                self::isInstanceOf(AssessmentItemInterface::class)
            );
    
        $scoringEnginesCollectionMock = $this->createMock(ScoringEnginesCollection::class);
        $scoringEnginesCollectionMock->method('getAll')->willReturn([$scoringEngine]);
    
        $this->scoringEngineRegistryMock
            ->expects(self::exactly(count($itemIds)))
            ->method('getScoringEnginesForItem')
            ->willReturn($scoringEnginesCollectionMock);

        $this->scoringEnginesFlusherMock
            ->expects(self::once())
            ->method('flushDeliveries')
            ->willThrowException(new ScoringEngineRecoverableException($exceptionMessage));

        $this->subject->process(
            $testCollectionMock,
            $this->deliveryMock
        );
    }

    protected function createTestMock(array $itemIds): AssessmentTestInterface
    {
        $scorableItems = array_map(
            function (string $itemId): AssessmentItemInterface {
                $mock = $this->createMock(AssessmentItemInterface::class);
                $mock
                    ->method('getIdentifier')
                    ->willReturn($itemId);

                return $mock;
            },
            $itemIds
        );

        $testMock = $this->createMock(AssessmentTestInterface::class);

        $testMock
            ->method('getItems')
            ->willReturn($scorableItems);

        $testMock
            ->method('getTitle')
            ->willReturn(self::TEST_TITLE);

        $testMock
            ->method('getId')
            ->willReturn(self::TEST_QTI_IDENTIFIER);

        return $testMock;
    }
}
