<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\ResponseHandler\ProcessingRule;

use App\Domain\Collection\GroupProcessingRule;
use App\Domain\Collection\ProcessingRules;
use App\Domain\Collection\ScheduleProcessingRulesCollection;
use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ResponseHandler;
use App\Domain\Exception\ProcessingRuleGetterException;
use App\Domain\ValueObject\ResponseHandler\EngineProcessingRule;
use App\Domain\ValueObject\ResponseHandler\ScheduleProcessingRule;
use App\Factory\ProcessingRulesFactory;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Scoring\Collection\ScoringEnginesCollection;
use App\Scoring\Engine\ScoringEngineInterface;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Service\ResponseHandler\ProcessingRule\ProcessingRuleGetter;
use App\Service\ResponseHandler\ResponseHandlerGetter;
use Cron\CronExpression;
use Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class ProcessingRuleGetterTest extends TestCase
{
    /** @var MockObject|ResponseHandlerGetter */
    private MockObject $responseHandlerGetterMock;

    /** @var MockObject|ProcessingRulesFactory */
    private MockObject $processingRulesFactoryMock;

    /** @var MockObject|ScoringEngineRegistry */
    private MockObject $scoringEngineRegistryMock;

    private ProcessingRuleGetter $processingRuleGetter;

    private const ENGINE_NAME = 'manual';
    private const CRONTAB_VALUE = '* * * * *';

    protected function setUp(): void
    {
        $this->responseHandlerGetterMock = $this->createMock(ResponseHandlerGetter::class);
        $this->processingRulesFactoryMock = $this->createMock(ProcessingRulesFactory::class);
        $this->scoringEngineRegistryMock = $this->createMock(ScoringEngineRegistry::class);

        $this->processingRuleGetter = new ProcessingRuleGetter(
            $this->responseHandlerGetterMock,
            $this->processingRulesFactoryMock,
            $this->scoringEngineRegistryMock
        );
    }

    public function testGetScheduleProcessingRuleFromWithoutResponseHandler(): void
    {
        $this->expectException(ProcessingRuleGetterException::class);
        $this->expectExceptionMessage('Error');

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTenantId')->willReturn('tenant-id');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);

        $this->responseHandlerGetterMock
            ->expects(self::once())
            ->method('getByDeliveryAndTenant')
            ->with($deliveryMock, 'tenant-id')
            ->willThrowException(new Exception('Error'));

        $this->processingRuleGetter->getScheduleProcessingRulesFromItem(
            $deliveryExecutionMock,
            $assessmentItemMock
        );
    }

    public function testGetScheduleProcessingRuleFromWithoutProcessingRules(): void
    {
        $this->expectException(ProcessingRuleGetterException::class);
        $this->expectExceptionMessage('Unable to get processing rules');

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTenantId')->willReturn('tenant-id');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);

        $responseHandlerMock = $this->createMock(ResponseHandler::class);
        $responseHandlerMock
            ->expects(self::once())
            ->method('getProcessingRules')
            ->willReturn([]);

        $this->responseHandlerGetterMock
            ->expects(self::once())
            ->method('getByDeliveryAndTenant')
            ->with($deliveryMock, 'tenant-id')
            ->willReturn($responseHandlerMock);

        $processingRulesMock = $this->createMock(ProcessingRules::class);
        $processingRulesMock
            ->expects(self::once())
            ->method('isEmpty')
            ->willReturn(true);

        $this->processingRulesFactoryMock
            ->expects(self::once())
            ->method('createFromArray')
            ->with([])
            ->willReturn($processingRulesMock);

        $this->processingRuleGetter->getScheduleProcessingRulesFromItem(
            $deliveryExecutionMock,
            $assessmentItemMock
        );
    }

    public function testGetScheduleProcessingRuleFromWithoutEngineProcessingRules(): void
    {
        $this->expectException(ProcessingRuleGetterException::class);
        $this->expectExceptionMessage('Unable to get processing rules for engines');

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTenantId')->willReturn('tenant-id');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);

        $responseHandlerMock = $this->createMock(ResponseHandler::class);
        $responseHandlerMock
            ->expects(self::once())
            ->method('getProcessingRules')
            ->willReturn([]);

        $this->responseHandlerGetterMock
            ->expects(self::once())
            ->method('getByDeliveryAndTenant')
            ->with($deliveryMock, 'tenant-id')
            ->willReturn($responseHandlerMock);

        $processingRulesMock = $this->createMock(ProcessingRules::class);
        $processingRulesMock
            ->expects(self::once())
            ->method('isEmpty')
            ->willReturn(false);

        $processingRulesMock
            ->expects(self::once())
            ->method('getAll')
            ->willReturn([]);

        $this->processingRulesFactoryMock
            ->expects(self::once())
            ->method('createFromArray')
            ->with([])
            ->willReturn($processingRulesMock);

        $scoringEnginesCollectionMock = $this->createMock(ScoringEnginesCollection::class);

        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getScoringEnginesForItem')
            ->with($assessmentItemMock)
            ->willReturn($scoringEnginesCollectionMock);

        $this->processingRuleGetter->getScheduleProcessingRulesFromItem(
            $deliveryExecutionMock,
            $assessmentItemMock
        );
    }

    public function testGetScheduleProcessingRuleReturnNull(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTenantId')->willReturn('tenant-id');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);

        $responseHandlerMock = $this->createMock(ResponseHandler::class);
        $responseHandlerMock
            ->expects(self::once())
            ->method('getProcessingRules')
            ->willReturn([]);

        $this->responseHandlerGetterMock
            ->expects(self::once())
            ->method('getByDeliveryAndTenant')
            ->with($deliveryMock, 'tenant-id')
            ->willReturn($responseHandlerMock);

        $processingRulesMock = $this->createMock(ProcessingRules::class);
        $processingRulesMock
            ->expects(self::once())
            ->method('isEmpty')
            ->willReturn(false);

        $engineProcessingRuleMock = $this->createMock(EngineProcessingRule::class);
        $engineProcessingRuleMock->method('isValueAny')->willReturn(true);
        $engineProcessingRuleMock->method('getValue')->willReturn(self::ENGINE_NAME);

        $scheduleProcessingRuleMock = $this->createMock(ScheduleProcessingRule::class);
        $scheduleProcessingRuleMock->method('isEmpty')->willReturn(true);

        $groupProcessingRuleMock = $this->createMock(GroupProcessingRule::class);
        $groupProcessingRuleMock
            ->expects(self::once())
            ->method('getEngineProcessingRule')
            ->willReturn($engineProcessingRuleMock);

        $groupProcessingRuleMock
            ->expects(self::once())
            ->method('getScheduleProcessingRule')
            ->willReturn($scheduleProcessingRuleMock);

        $processingRulesMock
            ->expects(self::once())
            ->method('getAll')
            ->willReturn([$groupProcessingRuleMock]);

        $this->processingRulesFactoryMock
            ->expects(self::once())
            ->method('createFromArray')
            ->with([])
            ->willReturn($processingRulesMock);

        $scoringEngineMock = $this->createMock(ScoringEngineInterface::class);
        $scoringEngineMock
            ->expects(self::once())
            ->method('isValidEngineProcessingRule')
            ->with($engineProcessingRuleMock)
            ->willReturn(true);

        $scoringEnginesCollectionMock = $this->createMock(ScoringEnginesCollection::class);
        $scoringEnginesCollectionMock
            ->expects(self::once())
            ->method('getAll')
            ->willReturn([$scoringEngineMock]);

        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getScoringEnginesForItem')
            ->with($assessmentItemMock)
            ->willReturn($scoringEnginesCollectionMock);

        $schedulesProcessingRulesCollection = $this->processingRuleGetter->getScheduleProcessingRulesFromItem(
            $deliveryExecutionMock,
            $assessmentItemMock
        );

        self::assertInstanceOf(ScheduleProcessingRulesCollection::class, $schedulesProcessingRulesCollection);
        self::assertIsArray($schedulesProcessingRulesCollection->getAll());
        self::assertNotEmpty($schedulesProcessingRulesCollection->getAll());
        self::assertCount(1, $schedulesProcessingRulesCollection->getAll());

        /** @var ScheduleProcessingRule $scheduleProcessingRule */
        foreach ($schedulesProcessingRulesCollection->getAll() as $groupName => $scheduleProcessingRule) {
            self::assertSame(self::ENGINE_NAME, $groupName);
            self::assertNull($scheduleProcessingRule);
        }
    }

    public function testGetScheduleProcessingRule(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTenantId')->willReturn('tenant-id');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);

        $responseHandlerMock = $this->createMock(ResponseHandler::class);
        $responseHandlerMock
            ->expects(self::once())
            ->method('getProcessingRules')
            ->willReturn([]);

        $this->responseHandlerGetterMock
            ->expects(self::once())
            ->method('getByDeliveryAndTenant')
            ->with($deliveryMock, 'tenant-id')
            ->willReturn($responseHandlerMock);

        $processingRulesMock = $this->createMock(ProcessingRules::class);
        $processingRulesMock
            ->expects(self::once())
            ->method('isEmpty')
            ->willReturn(false);

        $cronExpression = new CronExpression(self::CRONTAB_VALUE);

        $scheduleProcessingRuleMock = $this->createMock(ScheduleProcessingRule::class);
        $scheduleProcessingRuleMock->method('isEmpty')->willReturn(false);
        $scheduleProcessingRuleMock->method('getValue')->willReturn($cronExpression->getExpression());

        $engineProcessingRuleMock = $this->createMock(EngineProcessingRule::class);
        $engineProcessingRuleMock->method('isValueAny')->willReturn(true);
        $engineProcessingRuleMock->method('getValue')->willReturn(self::ENGINE_NAME);

        $groupProcessingRuleMock = $this->createMock(GroupProcessingRule::class);
        $groupProcessingRuleMock
            ->expects(self::once())
            ->method('getEngineProcessingRule')
            ->willReturn($engineProcessingRuleMock);

        $groupProcessingRuleMock
            ->expects(self::once())
            ->method('getScheduleProcessingRule')
            ->willReturn($scheduleProcessingRuleMock);

        $processingRulesMock
            ->expects(self::once())
            ->method('getAll')
            ->willReturn([$groupProcessingRuleMock]);

        $this->processingRulesFactoryMock
            ->expects(self::once())
            ->method('createFromArray')
            ->with([])
            ->willReturn($processingRulesMock);

        $scoringEngineMock = $this->createMock(ScoringEngineInterface::class);
        $scoringEngineMock
            ->expects(self::once())
            ->method('isValidEngineProcessingRule')
            ->with($engineProcessingRuleMock)
            ->willReturn(true);

        $scoringEnginesCollectionMock = $this->createMock(ScoringEnginesCollection::class);
        $scoringEnginesCollectionMock
            ->expects(self::once())
            ->method('getAll')
            ->willReturn([$scoringEngineMock]);

        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getScoringEnginesForItem')
            ->with($assessmentItemMock)
            ->willReturn($scoringEnginesCollectionMock);

        $schedulesProcessingRulesCollection = $this->processingRuleGetter->getScheduleProcessingRulesFromItem(
            $deliveryExecutionMock,
            $assessmentItemMock
        );

        self::assertInstanceOf(ScheduleProcessingRulesCollection::class, $schedulesProcessingRulesCollection);
        self::assertIsArray($schedulesProcessingRulesCollection->getAll());
        self::assertNotEmpty($schedulesProcessingRulesCollection->getAll());
        self::assertCount(1, $schedulesProcessingRulesCollection->getAll());

        /** @var ScheduleProcessingRule $scheduleProcessingRule */
        foreach ($schedulesProcessingRulesCollection->getAll() as $groupName => $scheduleProcessingRule) {
            self::assertSame(self::ENGINE_NAME, $groupName);
            self::assertSame(self::CRONTAB_VALUE, $scheduleProcessingRule->getValue());
        }
    }
}
