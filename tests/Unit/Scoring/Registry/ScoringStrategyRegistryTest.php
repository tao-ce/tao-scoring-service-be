<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Registry;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\ValueObject\ScoringStrategy;
use App\Scoring\Exception\UnscorableDeliveryExecutionException;
use App\Scoring\Registry\ScoringStrategyRegistry;
use App\Scoring\Strategy\ScoringStrategyInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ScoringStrategyRegistryTest extends TestCase
{
    private const STRATEGY_NAME = 'simpleScoringStrategy';
    private const TENANT_ID = 'tenantId';
    private const TAO_DELIVERY_EXECUTION_ID = 'taoDeliveryExecutionId';

    private ScoringStrategyInterface|MockObject $scoringStrategyMock;
    private DeliveryExecution|MockObject $deliveryExecutionMock;
    private ScoringStrategyRegistry $subject;

    protected function setUp(): void
    {
        $this->scoringStrategyMock = $this->createMock(ScoringStrategyInterface::class);
        $this->scoringStrategyMock
            ->method('getName')
            ->willReturn(self::STRATEGY_NAME);



        $this->deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $this->deliveryExecutionMock->method('getScoringStrategy')->willReturn(ScoringStrategy::fromString(self::STRATEGY_NAME));
        $this->deliveryExecutionMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $this->deliveryExecutionMock->method('getTaoIdentifier')->willReturn(self::TAO_DELIVERY_EXECUTION_ID);

        $this->subject = new ScoringStrategyRegistry([$this->scoringStrategyMock]);
    }

    public function testGetAvailableEngines(): void
    {
        $strategies = $this->subject->getAvailableScoringStrategies();

        self::assertCount(1, $strategies);
        self::assertSame($this->scoringStrategyMock, $strategies[self::STRATEGY_NAME]);
    }

    public function testGetScoringEngineForItem(): void
    {
        $this->scoringStrategyMock
            ->expects(self::once())
            ->method('supports')
            ->with($this->deliveryExecutionMock)
            ->willReturn(true);

        $this->assertSame(
            $this->scoringStrategyMock,
            $this->subject->getScoringStrategyForDeliveryExecution($this->deliveryExecutionMock)
        );
    }

    public function testGetScoringEngineForItemWhenNotSupported(): void
    {
        $this->scoringStrategyMock
            ->expects(self::once())
            ->method('supports')
            ->with($this->deliveryExecutionMock)
            ->willReturn(false);

        $this->expectException(UnscorableDeliveryExecutionException::class);

        $this->expectExceptionMessage(
            sprintf(
                '[T:%s] DeliveryExecution %s cannot be scored by any ScoringStrategy: requested strategy %s',
                self::TENANT_ID,
                self::TAO_DELIVERY_EXECUTION_ID,
                self::STRATEGY_NAME
            )
        );

        $this->subject->getScoringStrategyForDeliveryExecution($this->deliveryExecutionMock);
    }
}
