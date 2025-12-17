<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Submitter;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Factory\ScorableItemFactory;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Loader\AssessmentTestLoaderInterface;
use App\Repository\DeliveryExecutionRepository;
use App\Scoring\Engine\HblScoringEngine;
use App\Scoring\Engine\ScoringEngineInterface;
use App\Scoring\Exception\HblScoringEngineSubmitterException;
use App\Scoring\Exception\UnprocessableItemException;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Scoring\Submitter\HblScoringEngineSubmitter;
use Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class HblScoringEngineSubmitterTest extends TestCase
{
    private const SCORING_ENGINE = 'hbl';

    /** @var MockObject|DeliveryExecutionRepository */
    private MockObject $deliveryExecutionRepositoryMock;

    /** @var MockObject|ScoringEngineRegistry */
    private MockObject $scoringEngineRegistryMock;

    /** @var MockObject|AssessmentTestLoaderInterface */
    private MockObject $assessmentTestLoaderMock;
    
    /** @var MockObject|ScorableItemFactory */
    private ScorableItemFactory $scorableItemfactory;

    /** @var MockObject|LoggerInterface */
    private MockObject $loggerMock;

    private HblScoringEngineSubmitter $hblScoringEngineSubmitter;

    protected function setUp(): void
    {
        $this->deliveryExecutionRepositoryMock = $this->createMock(DeliveryExecutionRepository::class);
        $this->scoringEngineRegistryMock = $this->createMock(ScoringEngineRegistry::class);
        $this->assessmentTestLoaderMock = $this->createMock(AssessmentTestLoaderInterface::class);
        $this->scorableItemfactory = $this->createMock(ScorableItemFactory::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->hblScoringEngineSubmitter = new HblScoringEngineSubmitter(
            $this->deliveryExecutionRepositoryMock,
            $this->scoringEngineRegistryMock,
            $this->assessmentTestLoaderMock,
            $this->scorableItemfactory,
            $this->loggerMock
        );
    }

    public function testSubmitResponsesFromThrowException(): void
    {
        $this->expectException(HblScoringEngineSubmitterException::class);
        $this->expectExceptionMessage('Unable to find `hbl` scoring engine');

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findByStatus')
            ->with('pending')
            ->willReturn([]);

        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getHblScoringEngine')
            ->willReturn(null);

        $this->hblScoringEngineSubmitter->submitResponsesFrom([]);
    }

    public function testSubmitResponsesLogUnableToObtainItem(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('TAO-IDENTIFIER');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findByStatus')
            ->with('pending')
            ->willReturn([$deliveryExecutionMock]);

        $hblScoringEngineMock = $this->createMock(HblScoringEngine::class);

        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getHblScoringEngine')
            ->willReturn($hblScoringEngineMock);

        $this->assessmentTestLoaderMock
            ->expects(self::once())
            ->method('loadByDeliveryId')
            ->with('TAO-IDENTIFIER')
            ->willThrowException(new Exception('Error'));

        $this->loggerMock
            ->expects(self::once())
            ->method('warning')
            ->with('Unable to obtain items of delivery `TAO-IDENTIFIER`: Error');

        $this->hblScoringEngineSubmitter->submitResponsesFrom([]);
    }

    public function testSubmitResponsesLogUnableToObtainScoringEngine(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('TAO-IDENTIFIER');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn('TAO-IDENTIFIER');

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findByStatus')
            ->with('pending')
            ->willReturn([$deliveryExecutionMock]);

        $itemMock = $this->createMock(AssessmentItemInterface::class);
        $itemMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $assessmentTestMock = $this->createMock(AssessmentTestInterface::class);
        $assessmentTestMock->method('getItems')->willReturn([$itemMock]);

        $hblScoringEngineMock = $this->createMock(HblScoringEngine::class);
        $hblScoringEngineMock->method('getName')->willReturn(self::SCORING_ENGINE);

        $this->scoringEngineRegistryMock
            ->expects(self::exactly(2))
            ->method('getHblScoringEngine')
            ->willReturn($hblScoringEngineMock);

        $this->assessmentTestLoaderMock
            ->expects(self::once())
            ->method('loadByDeliveryId')
            ->with('TAO-IDENTIFIER')
            ->willReturn($assessmentTestMock);

        $this->loggerMock
            ->expects(self::once())
            ->method('warning')
            ->with(
                sprintf(
                    'Item `%s` of delivery execution `%s` is not supported by: %s',
                    'IDENTIFIER',
                    'TAO-IDENTIFIER',
                    self::SCORING_ENGINE));

        $this->hblScoringEngineSubmitter->submitResponsesFrom([]);
    }

    public function testSubmitResponses(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('TAO-IDENTIFIER');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findByStatus')
            ->with('pending')
            ->willReturn([$deliveryExecutionMock]);

        $itemMock = $this->createMock(AssessmentItemInterface::class);
        $itemMock->method('isExternallyScored')->willReturn(true);
        $itemMock->method('getIdentifier')->willReturn('IDENTIFIER');
        
        $scorableItem = $this->scorableItemfactory->createFromItem($itemMock);

        $assessmentTestMock = $this->createMock(AssessmentTestInterface::class);
        $assessmentTestMock->method('getItems')->willReturn([$itemMock]);

        $hblScoringEngineMock = $this->createMock(HblScoringEngine::class);
        $hblScoringEngineMock->method('supports')->willReturn(true);
        $hblScoringEngineMock
            ->expects(self::once())
            ->method('score')
            ->with($deliveryExecutionMock, $itemMock, $scorableItem);

        $this->scoringEngineRegistryMock
            ->expects(self::exactly(2))
            ->method('getHblScoringEngine')
            ->willReturn($hblScoringEngineMock);

        $this->assessmentTestLoaderMock
            ->expects(self::once())
            ->method('loadByDeliveryId')
            ->with('TAO-IDENTIFIER')
            ->willReturn($assessmentTestMock);

        $this->hblScoringEngineSubmitter->submitResponsesFrom([]);
    }

    public function testSubmitResponsesWithTypeDelivery(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('TAO-IDENTIFIER');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findAllByStatusDeliveryTaoIdentifier')
            ->with('pending', [])
            ->willReturn([$deliveryExecutionMock]);

        $itemMock = $this->createMock(AssessmentItemInterface::class);
        $itemMock->method('getIdentifier')->willReturn('IDENTIFIER');
    
        $scorableItem = $this->scorableItemfactory->createFromItem($itemMock);
        
        $assessmentTestMock = $this->createMock(AssessmentTestInterface::class);
        $assessmentTestMock->method('getItems')->willReturn([$itemMock]);

        $hblScoringEngineMock = $this->createMock(HblScoringEngine::class);
        $hblScoringEngineMock->method('supports')->willReturn(true);
        $hblScoringEngineMock
            ->expects(self::once())
            ->method('score')
            ->with($deliveryExecutionMock, $itemMock, $scorableItem);

        $this->scoringEngineRegistryMock
            ->expects(self::exactly(2))
            ->method('getHblScoringEngine')
            ->willReturn($hblScoringEngineMock);

        $this->assessmentTestLoaderMock
            ->expects(self::once())
            ->method('loadByDeliveryId')
            ->with('TAO-IDENTIFIER')
            ->willReturn($assessmentTestMock);

        $this->hblScoringEngineSubmitter->submitResponsesFrom([], 'delivery');
    }

    public function testSubmitResponsesWithTypeDeliveryExecution(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('TAO-IDENTIFIER');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('findAllByStatusTaoIdentifier')
            ->with('pending', [])
            ->willReturn([$deliveryExecutionMock]);

        $itemMock = $this->createMock(AssessmentItemInterface::class);
        $itemMock->method('getIdentifier')->willReturn('IDENTIFIER');
    
        $scorableItem= $this->scorableItemfactory->createFromItem($itemMock);

        $assessmentTestMock = $this->createMock(AssessmentTestInterface::class);
        $assessmentTestMock->method('getItems')->willReturn([$itemMock]);

        $hblScoringEngineMock = $this->createMock(HblScoringEngine::class);
        $hblScoringEngineMock->method('supports')->willReturn(true);
        $hblScoringEngineMock
            ->expects(self::once())
            ->method('score')
            ->with($deliveryExecutionMock, $itemMock, $scorableItem);

        $this->scoringEngineRegistryMock
            ->expects(self::exactly(2))
            ->method('getHblScoringEngine')
            ->willReturn($hblScoringEngineMock);

        $this->assessmentTestLoaderMock
            ->expects(self::once())
            ->method('loadByDeliveryId')
            ->with('TAO-IDENTIFIER')
            ->willReturn($assessmentTestMock);

        $this->hblScoringEngineSubmitter->submitResponsesFrom([], 'delivery_execution');
    }
}
