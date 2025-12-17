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
use App\Domain\Entity\ScorableItemSchedule;
use App\Domain\Exception\DeliveryExecutionSubmitterException;
use App\Domain\Exception\ScoringEngineValidatorException;
use App\Gateway\AssessmentResultDownloadGatewayInterface;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;
use App\Repository\ScorableItemRepository;
use App\Scoring\Collection\ScoringEnginesCollection;
use App\Scoring\Engine\ScoringEngineInterface;
use App\Scoring\Flusher\ScoringEnginesFlusherInterface;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Service\Assessment\AssessmentItemsGetter;
use App\Service\DeliveryExecution\DeliveryExecutionStatusUpdater;
use App\Service\DeliveryExecution\DeliveryExecutionStorer;
use App\Service\Score\DeliveryExecutionScorableItemValidator;
use App\Service\Score\DeliveryExecutionSubmitter;
use App\Service\Score\ScorableItemScheduleValidator;
use Carbon\Carbon;
use Doctrine\Common\Collections\ArrayCollection;
use Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class DeliveryExecutionSubmitterTest extends TestCase
{
    /** @var MockObject|AssessmentResultDownloadGatewayInterface */
    private MockObject $assessmentResultDownloadGatewayMock;

    /** @var MockObject|AssessmentItemsGetter */
    private MockObject $assessmentItemsGetterMock;

    /** @var MockObject|ScoringEngineRegistry */
    private MockObject $scoringEngineRegistryMock;

    /** @var MockObject|ScoringEnginesFlusherInterface */
    private MockObject $scoringEnginesFlusherMock;

    /** @var MockObject|DeliveryExecutionScorableItemValidator */
    private MockObject $deliveryExecutionScorableItemValidatorMock;
    
    /** @var MockObject|ScorableItemScheduleValidator */
    private MockObject $scorableItemScheduleValidatorMock;

    /** @var MockObject|DeliveryExecutionStorer */
    private MockObject $deliveryExecutionStorerMock;

    /** @var MockObject|DeliveryExecutionStatusUpdater */
    private MockObject $deliveryExecutionStatusUpdaterMock;

    /** @var MockObject|ScorableItemRepository */
    private MockObject $scorableItemRepositoryMock;

    /** @var MockObject|LoggerInterface */
    private MockObject $loggerMock;

    private DeliveryExecutionSubmitter $deliveryExecutionSubmitter;
    
    private const ENGINE_NAME = 'manual';
    private const STATUS_PENDING = 'pending';

    protected function setUp(): void
    {
        $this->assessmentResultDownloadGatewayMock = $this->createMock(AssessmentResultDownloadGatewayInterface::class);
        $this->assessmentItemsGetterMock = $this->createMock(AssessmentItemsGetter::class);
        $this->scoringEngineRegistryMock = $this->createMock(ScoringEngineRegistry::class);
        $this->scoringEnginesFlusherMock = $this->createMock(ScoringEnginesFlusherInterface::class);
        $this->deliveryExecutionScorableItemValidatorMock = $this->createMock(DeliveryExecutionScorableItemValidator::class);
        $this->scorableItemScheduleValidatorMock = $this->createMock(ScorableItemScheduleValidator::class);
        $this->deliveryExecutionStorerMock = $this->createMock(DeliveryExecutionStorer::class);
        $this->deliveryExecutionStatusUpdaterMock = $this->createMock(DeliveryExecutionStatusUpdater::class);
        $this->scorableItemRepositoryMock = $this->createMock(ScorableItemRepository::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->deliveryExecutionSubmitter = new DeliveryExecutionSubmitter(
            $this->assessmentResultDownloadGatewayMock,
            $this->assessmentItemsGetterMock,
            $this->scoringEngineRegistryMock,
            $this->scoringEnginesFlusherMock,
            $this->deliveryExecutionScorableItemValidatorMock,
            $this->scorableItemScheduleValidatorMock,
            $this->deliveryExecutionStorerMock,
            $this->deliveryExecutionStatusUpdaterMock,
            $this->scorableItemRepositoryMock,
            $this->loggerMock
        );
    }

    public function testSubmitWithInvalidItem(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');
        $deliveryExecutionMock->method('getTenantId')->willReturn('TENANT_ID');

        $this->assessmentResultDownloadGatewayMock
            ->expects(self::once())
            ->method('getStoragePath')
            ->with('TAO_IDENTIFIER', 'TAO_IDENTIFIER')
            ->willReturn('path/file.xml');

        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $assessmentItemCollectionMock = $this->createMock(AssessmentItemCollection::class);
        $assessmentItemCollectionMock
            ->expects(self::once())
            ->method('getItems')
            ->willReturn([$assessmentItemMock]);

        $this->assessmentItemsGetterMock
            ->expects(self::once())
            ->method('getScorableItems')
            ->with('TAO_IDENTIFIER', 'TENANT_ID', 'path/file.xml')
            ->willReturn($assessmentItemCollectionMock);

        $this->deliveryExecutionScorableItemValidatorMock
            ->expects(self::once())
            ->method('validate')
            ->willThrowException(new ScoringEngineValidatorException('Error'));

        $this->scoringEnginesFlusherMock
            ->expects(self::never())
            ->method('flushResponses');

        $this->deliveryExecutionStatusUpdaterMock
            ->expects(self::once())
            ->method('updateStatusToSent')
            ->with($deliveryExecutionMock);

        $this->deliveryExecutionStorerMock
            ->expects(self::once())
            ->method('store')
            ->with($deliveryExecutionMock);

        $this->loggerMock
            ->expects(self::exactly(2))
            ->method('debug')
            ->withConsecutive(
                ['[T:TENANT_ID] Item `IDENTIFIER` will not be submitted: Error'],
                ['[T:TENANT_ID] Delivery Execution `TAO_IDENTIFIER` has nothing sent']
            );

        $this->deliveryExecutionSubmitter->submit($deliveryExecutionMock);
    }

    public function testSubmitThrowExceptionFlushingResponses(): void
    {
        $this->expectException(DeliveryExecutionSubmitterException::class);
        $this->expectExceptionMessage('Error during flushing scoring engines: Error');

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');

        $scorableItemScheduleMock = $this->createMock(ScorableItemSchedule::class);
        $scorableItemScheduleMock->method('getStatus')->willReturn(self::STATUS_PENDING);
        $scorableItemScheduleMock->method('getEngineName')->willReturn(self::ENGINE_NAME);
        $scorableItemScheduleMock->method('getSchedule')->willReturn(Carbon::now());
        
        $scorableItem = $this->createMock(ScorableItem::class);
        $scorableItem->method('setStatus')->with(self::STATUS_PENDING);
        
        $scorableItem->method('getScorableItemSchedules')->willReturn(new ArrayCollection([$scorableItemScheduleMock]));
        
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');
        $deliveryExecutionMock->method('getTenantId')->willReturn('TENANT_ID');
        $deliveryExecutionMock
            ->expects(self::once())
            ->method('getScorableItemById')
            ->with('IDENTIFIER')
            ->willReturn($scorableItem);

        $this->assessmentResultDownloadGatewayMock
            ->expects(self::once())
            ->method('getStoragePath')
            ->with('TAO_IDENTIFIER', 'TAO_IDENTIFIER')
            ->willReturn('path/file.xml');

        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $assessmentItemCollectionMock = $this->createMock(AssessmentItemCollection::class);
        $assessmentItemCollectionMock
            ->expects(self::once())
            ->method('getItems')
            ->willReturn([$assessmentItemMock]);

        $this->assessmentItemsGetterMock
            ->expects(self::once())
            ->method('getScorableItems')
            ->with('TAO_IDENTIFIER', 'TENANT_ID', 'path/file.xml')
            ->willReturn($assessmentItemCollectionMock);

        $this->deliveryExecutionScorableItemValidatorMock
            ->expects(self::once())
            ->method('validate')
            ->with($deliveryExecutionMock, $assessmentItemMock);

        $scoringEngineMock = $this->createMock(ScoringEngineInterface::class);
        $scoringEngineMock->method('getName')->willReturn(self::ENGINE_NAME);
        $scoringEngineMock
            ->expects(self::once())
            ->method('score')
            ->with($deliveryExecutionMock, $assessmentItemMock);

        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getScoringEngineByName')
            ->with(self::ENGINE_NAME)
            ->willReturn($scoringEngineMock);

        $this->scoringEnginesFlusherMock
            ->expects(self::once())
            ->method('flushResponses')
            ->willThrowException(new Exception('Error'));

        $this->deliveryExecutionSubmitter->submit($deliveryExecutionMock);
    }

    public function testSubmit(): void
    {
        $firstScorableItemScheduleMock = $this->createMock(ScorableItemSchedule::class);
        $firstScorableItemScheduleMock->method('getStatus')->willReturn(self::STATUS_PENDING);
        $firstScorableItemScheduleMock->method('getEngineName')->willReturn(self::ENGINE_NAME);
        $firstScorableItemScheduleMock->method('getSchedule')->willReturn(Carbon::now());
        
        $firstScorableItem = $this->createMock(ScorableItem::class);
        $firstScorableItem->method('setStatus')->with('pending');
        $firstScorableItem
            ->method('getScorableItemSchedules')
            ->willReturn(new ArrayCollection([$firstScorableItemScheduleMock]));
    
        $secondScorableItemScheduleMock = $this->createMock(ScorableItemSchedule::class);
        $secondScorableItemScheduleMock->method('getStatus')->willReturn(self::STATUS_PENDING);
        $secondScorableItemScheduleMock->method('getEngineName')->willReturn(self::ENGINE_NAME);
        $secondScorableItemScheduleMock->method('getSchedule')->willReturn(Carbon::now());
        
        $secondScorableItem = $this->createMock(ScorableItem::class);
        $secondScorableItem->method('setStatus')->with('pending');
        $secondScorableItem
            ->method('getScorableItemSchedules')
            ->willReturn(new ArrayCollection([$secondScorableItemScheduleMock]));

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');
        $deliveryExecutionMock->method('getTenantId')->willReturn('TENANT_ID');
        $deliveryExecutionMock
            ->expects(self::exactly(2))
            ->method('getScorableItemById')
            ->withConsecutive(
                ['FIRST_IDENTIFIER'], ['SECOND_IDENTIFIER']
            )
            ->willReturnOnConsecutiveCalls(
                $firstScorableItem, $secondScorableItem
            );

        $this->assessmentResultDownloadGatewayMock
            ->expects(self::once())
            ->method('getStoragePath')
            ->with('TAO_IDENTIFIER', 'TAO_IDENTIFIER')
            ->willReturn('path/file.xml');

        $firstAssessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $firstAssessmentItemMock->method('getIdentifier')->willReturn('FIRST_IDENTIFIER');

        $secondAssessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $secondAssessmentItemMock->method('getIdentifier')->willReturn('SECOND_IDENTIFIER');

        $assessmentItemCollectionMock = $this->createMock(AssessmentItemCollection::class);
        $assessmentItemCollectionMock
            ->expects(self::once())
            ->method('getItems')
            ->willReturn([$firstAssessmentItemMock, $secondAssessmentItemMock]);

        $this->assessmentItemsGetterMock
            ->expects(self::once())
            ->method('getScorableItems')
            ->with('TAO_IDENTIFIER', 'TENANT_ID', 'path/file.xml')
            ->willReturn($assessmentItemCollectionMock);

        $this->deliveryExecutionScorableItemValidatorMock
            ->expects(self::exactly(2))
            ->method('validate')
            ->withConsecutive(
                [$deliveryExecutionMock, $firstAssessmentItemMock], [$deliveryExecutionMock, $secondAssessmentItemMock]
            );

        $scoringEngineMock = $this->createMock(ScoringEngineInterface::class);
        $scoringEngineMock
            ->expects(self::exactly(2))
            ->method('score')
            ->withConsecutive(
                [$deliveryExecutionMock, $firstAssessmentItemMock], [$deliveryExecutionMock, $secondAssessmentItemMock]
            );

        $this->scoringEngineRegistryMock
            ->expects(self::exactly(2))
            ->method('getScoringEngineByName')
            ->with(self::ENGINE_NAME)
            ->willReturn($scoringEngineMock);

        $this->scoringEnginesFlusherMock
            ->expects(self::once())
            ->method('flushResponses');

        $this->deliveryExecutionStorerMock
            ->expects(self::once())
            ->method('store')
            ->with($deliveryExecutionMock);

        $this->scorableItemRepositoryMock
            ->expects(self::once())
            ->method('countByStatusSchedule')
            ->with($deliveryExecutionMock)
            ->willReturn(0);

        $this->deliveryExecutionStatusUpdaterMock
            ->expects(self::once())
            ->method('updateStatusToSent')
            ->with($deliveryExecutionMock);

        $this->deliveryExecutionSubmitter->submit($deliveryExecutionMock);
    }
}
