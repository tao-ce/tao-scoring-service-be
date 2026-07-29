<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Score;

use App\Domain\Collection\ScheduleProcessingRulesCollection;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\Exception\ProcessingRuleGetterException;
use App\Domain\ValueObject\ResponseHandler\ScheduleProcessingRule;
use App\Factory\ScorableElementScheduleFactory;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Service\ResponseHandler\ProcessingRule\ProcessingRuleGetter;
use App\Service\Score\DeliveryExecutionScorableItemScheduler;
use Carbon\Carbon;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class DeliveryExecutionScorableItemSchedulerTest extends TestCase
{
    private ProcessingRuleGetter|MockObject $processingRuleGetterMock;
    private ScorableElementScheduleFactory|MockObject $scorableElementScheduleFactoryMock;
    private LoggerInterface|MockObject $loggerMock;
    private DeliveryExecution|MockObject $deliveryExecutionMock;
    private AssessmentItemInterface|MockObject $itemMock;
    
    private const ENGINE_NAME = 'manual';

    private DeliveryExecutionScorableItemScheduler $deliveryExecutionScorableItemScheduler;

    protected function setUp(): void
    {
        $this->processingRuleGetterMock = $this->createMock(ProcessingRuleGetter::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->scorableElementScheduleFactoryMock = $this->createMock(ScorableElementScheduleFactory::class);
        $this->deliveryExecutionScorableItemScheduler = new DeliveryExecutionScorableItemScheduler(
            $this->processingRuleGetterMock,
            $this->scorableElementScheduleFactoryMock,
            $this->loggerMock
        );

        $this->deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $this->itemMock = $this->createMock(AssessmentItemInterface::class);

        Carbon::setTestNow('2022-01-01 00:00:00');
    }

    public function testScheduleWithoutScorableItem(): void
    {
        $this->itemMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $this->deliveryExecutionMock
            ->expects(self::once())
            ->method('getScorableItemById')
            ->with('IDENTIFIER')
            ->willReturn(null);

        $this->deliveryExecutionMock->method('getTenantId')->willReturn('TENANT_ID');

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with('[T:TENANT_ID] Item `IDENTIFIER` cannot be schedule because it does not exist');

        $this->deliveryExecutionScorableItemScheduler->schedule(
            $this->deliveryExecutionMock,
            $this->itemMock
        );
    }

    public function testScheduleLogExceptionFromProcessingRuleGetter(): void
    {
        $scorableItem = $this->createMock(ScorableItem::class);

        $this->itemMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $this->deliveryExecutionMock
            ->expects(self::once())
            ->method('getScorableItemById')
            ->with('IDENTIFIER')
            ->willReturn($scorableItem);

        $this->deliveryExecutionMock->method('getTenantId')->willReturn('TENANT_ID');
        $this->deliveryExecutionMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');

        $scheduleProcessingRuleMock = $this->createMock(ScheduleProcessingRule::class);
        $scheduleProcessingRuleMock->method('getDateTime')->willReturn(Carbon::now());

        $this->processingRuleGetterMock
            ->expects(self::once())
            ->method('getScheduleProcessingRulesFromItem')
            ->with($this->deliveryExecutionMock, $this->itemMock)
            ->willThrowException(new ProcessingRuleGetterException('Error'));

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with('[T:TENANT_ID] Item `IDENTIFIER` cannot be schedule: Error');

        $this->deliveryExecutionScorableItemScheduler->schedule(
            $this->deliveryExecutionMock,
            $this->itemMock
        );
    }

    public function testScheduleWithoutScheduleProcessingRule(): void
    {
        $scorableItem = $this->createMock(ScorableItem::class);
        $scorableItem->method('getQtiIdentifier')->willReturn('IDENTIFIER');
        
        $scorableItem
            ->expects(self::never())
            ->method('setStatus');

        $this->itemMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $this->deliveryExecutionMock
            ->expects(self::once())
            ->method('getScorableItemById')
            ->with('IDENTIFIER')
            ->willReturn($scorableItem);

        $this->deliveryExecutionMock->method('getTenantId')->willReturn('TENANT_ID');
        $this->deliveryExecutionMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');
    
        $scheduleProcessingRulesCollectionMock = $this->createMock(ScheduleProcessingRulesCollection::class);
        $scheduleProcessingRulesCollectionMock
            ->method('getAll')
            ->willReturn([self::ENGINE_NAME => null]);
    
        $this->processingRuleGetterMock
            ->expects(self::once())
            ->method('getScheduleProcessingRulesFromItem')
            ->with($this->deliveryExecutionMock, $this->itemMock)
            ->willReturn($scheduleProcessingRulesCollectionMock);

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with('[T:TENANT_ID] Item `IDENTIFIER` cannot be schedule for engine manual, schedule is NULL');

        $this->deliveryExecutionScorableItemScheduler->schedule(
            $this->deliveryExecutionMock,
            $this->itemMock
        );
    }

    public function testScheduleWithScheduleProcessingRule(): void
    {
        $scorableItem = $this->createMock(ScorableItem::class);
        $scorableItem->method('getQtiIdentifier')->willReturn('IDENTIFIER');

        $scorableItem
            ->expects(self::once())
            ->method('setStatus')
            ->with('scheduled');

        $this->itemMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $this->deliveryExecutionMock
            ->expects(self::once())
            ->method('getScorableItemById')
            ->with('IDENTIFIER')
            ->willReturn($scorableItem);

        $this->deliveryExecutionMock->method('getTenantId')->willReturn('TENANT_ID');
        $this->deliveryExecutionMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');
        
        $scheduleProcessingRuleMock = $this->createMock(ScheduleProcessingRule::class);
        $scheduleProcessingRuleMock->method('isEmpty')->willReturn(false);
        $scheduleProcessingRuleMock->method('getDateTime')->willReturn(Carbon::now());

        $scheduleProcessingRulesCollectionMock = $this->createMock(ScheduleProcessingRulesCollection::class);
        $scheduleProcessingRulesCollectionMock
            ->method('getAll')
            ->willReturn([self::ENGINE_NAME => $scheduleProcessingRuleMock]);
        
        $this->processingRuleGetterMock
            ->expects(self::once())
            ->method('getScheduleProcessingRulesFromItem')
            ->with($this->deliveryExecutionMock, $this->itemMock)
            ->willReturn($scheduleProcessingRulesCollectionMock);

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with('[T:TENANT_ID] Item `IDENTIFIER` was scheduled for the date: 2022-01-01T00:00:00+00:00');

        $this->deliveryExecutionScorableItemScheduler->schedule(
            $this->deliveryExecutionMock,
            $this->itemMock
        );
    }
}
