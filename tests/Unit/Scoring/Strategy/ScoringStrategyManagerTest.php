<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Strategy;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\ValueObject\ScoringStrategy;
use App\Scoring\Exception\ScoringStrategyManagerException;
use App\Scoring\Exception\ScoringStrategyRunException;
use App\Scoring\Exception\UnscorableDeliveryExecutionException;
use App\Scoring\Registry\ScoringStrategyRegistry;
use App\Scoring\Strategy\ScoringStrategyInterface;
use App\Scoring\Strategy\ScoringStrategyManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ScoringStrategyManagerTest extends TestCase
{
    public const TENANT_ID = 'tenant_id';
    public const TAO_DELIVERY_EXECUTION_ID = 'tao_delivery_execution_id';
    public const SCORING_STRATEGY = 'threeBlindScoringStrategy';
    private ScoringStrategyRegistry|MockObject $scoringStrategyRegistryMock;
    private LoggerInterface|MockObject $loggerMock;
    private ScoringStrategyManager $subject;

    protected function setUp(): void
    {
        $this->scoringStrategyRegistryMock = $this->createMock(ScoringStrategyRegistry::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new ScoringStrategyManager(
            $this->scoringStrategyRegistryMock,
            $this->loggerMock
        );
    }

    public function testItRuns(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn(self::TAO_DELIVERY_EXECUTION_ID);
        $deliveryExecutionMock->method('getScoringStrategy')
            ->willReturn(ScoringStrategy::fromString(self::SCORING_STRATEGY));

        $scoringStrategyMock = $this->createMock(ScoringStrategyInterface::class);
        $scoringStrategyMock->method('getName')->willReturn(self::SCORING_STRATEGY);

        $this->scoringStrategyRegistryMock
            ->expects($this->once())
            ->method('getScoringStrategyForDeliveryExecution')
            ->with($deliveryExecutionMock)
            ->willReturn($scoringStrategyMock);

        $this->loggerMock
            ->expects(self::any())
            ->method('debug')
            ->with(
                sprintf(
                    '[T:%s] ScoringStrategy selected for DeliveryExecution `%s`: %s',
                    self::TENANT_ID,
                    self::TAO_DELIVERY_EXECUTION_ID,
                    self::SCORING_STRATEGY
                )
            );

        $this->subject->execute($deliveryExecutionMock);
    }

    public function testItFailsOnScoringStrategyTermination(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn(self::TAO_DELIVERY_EXECUTION_ID);
        $deliveryExecutionMock->method('getScoringStrategy')
            ->willReturn(ScoringStrategy::fromString(self::SCORING_STRATEGY));

        $scoringStrategyMock = $this->createMock(ScoringStrategyInterface::class);
        $scoringStrategyMock->method('getName')->willReturn(self::SCORING_STRATEGY);

        $this->scoringStrategyRegistryMock
            ->expects($this->once())
            ->method('getScoringStrategyForDeliveryExecution')
            ->with($deliveryExecutionMock)
            ->willReturn($scoringStrategyMock);

        $this->loggerMock
            ->expects(self::any())
            ->method('debug')
            ->withConsecutive(
                [sprintf(
                    '[T:%s] ScoringStrategy selected for DeliveryExecution `%s`: %s',
                    self::TENANT_ID,
                    self::TAO_DELIVERY_EXECUTION_ID,
                    self::SCORING_STRATEGY
                )],
                [
                    sprintf(
                        '[T:%s] ScoringStrategy: `%s` for DeliveryExecution `%s` was terminated',
                        self::TENANT_ID,
                        self::SCORING_STRATEGY,
                        self::TAO_DELIVERY_EXECUTION_ID,
                    )
                ]
            );

        $scoringStrategyMock
            ->expects(self::once())
            ->method('run')
            ->with($deliveryExecutionMock)
            ->willThrowException(new ScoringStrategyRunException('Some ScoringStrategy Exception'));

        self::expectException(ScoringStrategyRunException::class);
        self::expectExceptionMessage('Some ScoringStrategy Exception');

        $this->subject->execute($deliveryExecutionMock);
    }

    public function testItFailsOnNotSupportedScoringStrategy(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn(self::TAO_DELIVERY_EXECUTION_ID);
        $deliveryExecutionMock->method('getScoringStrategy')
            ->willReturn(ScoringStrategy::fromString(self::SCORING_STRATEGY));

        $errorMessage =                 sprintf(
            '[T:%s] DeliveryExecution %s cannot be scored by any ScoringStrategy: requested strategy %s',
            self::TENANT_ID,
            self::TAO_DELIVERY_EXECUTION_ID,
            self::SCORING_STRATEGY
        );

        $this->scoringStrategyRegistryMock
            ->expects($this->once())
            ->method('getScoringStrategyForDeliveryExecution')
            ->with($deliveryExecutionMock)
            ->willThrowException(new UnscorableDeliveryExecutionException(
                $errorMessage
            ));

        self::expectException(ScoringStrategyManagerException::class);
        self::expectExceptionMessage($errorMessage);

        $this->subject->execute($deliveryExecutionMock);
    }
}
