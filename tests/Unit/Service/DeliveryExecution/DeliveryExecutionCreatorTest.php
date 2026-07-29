<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\DeliveryExecution;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Factory\DeliveryExecutionFactory;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;
use App\Qti\AssessmentTest\Loader\AssessmentTestLoaderInterface;
use App\Service\Assessment\AssessmentItemsGetter;
use App\Service\Assessment\AssessmentResultDownloader;
use App\Service\DeliveryExecution\DeliveryExecutionCreator;
use App\Service\DeliveryExecution\DeliveryExecutionManager;
use App\Service\DeliveryExecution\DeliveryExecutionStatusUpdater;
use App\Service\DeliveryExecution\DeliveryExecutionStorer;
use App\Service\DeliveryExecution\DeliveryExecutionTransaction;
use App\Service\ItemProcessor\DeliveryExecutionItemProcessor;
use App\Service\ResponseHandler\ResponseHandlerChecker;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class DeliveryExecutionCreatorTest extends TestCase
{
    private AssessmentResultDownloader|MockObject $assessmentResultDownloaderMock;
    private AssessmentItemsGetter|MockObject $assessmentItemsGetterMock;
    private DeliveryExecutionFactory|MockObject $deliveryExecutionFactoryMock;
    private DeliveryExecutionItemProcessor|MockObject $deliveryExecutionItemProcessorMock;
    private DeliveryExecutionStorer|MockObject $deliveryExecutionStorerMock;
    private ResponseHandlerChecker|MockObject $responseHandlerCheckerMock;
    private DeliveryExecutionStatusUpdater|MockObject $deliveryExecutionStatusUpdaterMock;   
    private DeliveryExecutionTransaction|MockObject  $deliveryExecutionTransactionMock;
    private DeliveryExecutionManager|MockObject  $deliveryExecutionManagerMock;
    private AssessmentTestLoaderInterface|MockObject $assessmentTestLoaderMock;
    private DeliveryExecutionCreator $subject;

    protected function setUp(): void
    {
        $this->assessmentResultDownloaderMock = $this->createMock(AssessmentResultDownloader::class);
        $this->assessmentItemsGetterMock = $this->createMock(AssessmentItemsGetter::class);
        $this->deliveryExecutionFactoryMock = $this->createMock(DeliveryExecutionFactory::class);
        $this->deliveryExecutionItemProcessorMock = $this->createMock(DeliveryExecutionItemProcessor::class);
        $this->deliveryExecutionStorerMock = $this->createMock(DeliveryExecutionStorer::class);
        $this->responseHandlerCheckerMock = $this->createMock(ResponseHandlerChecker::class);
        $this->deliveryExecutionStatusUpdaterMock = $this->createMock(DeliveryExecutionStatusUpdater::class);
        $this->deliveryExecutionTransactionMock = $this->createMock(DeliveryExecutionTransaction::class);
        $this->deliveryExecutionManagerMock = $this->createMock(DeliveryExecutionManager::class);
        $this->assessmentTestLoaderMock = $this->createMock(AssessmentTestLoaderInterface::class);


        $this->subject = new DeliveryExecutionCreator(
            $this->assessmentResultDownloaderMock,
            $this->assessmentItemsGetterMock,
            $this->assessmentTestLoaderMock,
            $this->deliveryExecutionFactoryMock,
            $this->deliveryExecutionItemProcessorMock,
            $this->deliveryExecutionStorerMock,
            $this->responseHandlerCheckerMock,
            $this->deliveryExecutionStatusUpdaterMock,
            $this->deliveryExecutionTransactionMock,
            $this->deliveryExecutionManagerMock,
        );
    }

    public function testCreate(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock
            ->method('getTaoIdentifier')
            ->willReturn($taoDeliveryId = 'tao-delivery-id');

        $this->assessmentResultDownloaderMock
            ->expects(self::once())
            ->method('download')
            ->with(
                'tenant-id',
                $taoDeliveryId,
                ($taoDeliveryExecutionIdentifier = 'tao-delivery-execution-id')
            )
            ->willReturn($assessmentResultPath = '/');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock
            ->method('getDelivery')
            ->willReturn($deliveryMock);

        $deliveryExecutionParams = [
            $taoDeliveryExecutionIdentifier,
            $taoTestTakerIdentifier = 'tao-test-taker-id',
            $assessmentResultPath,
            $deliveryMock,
            $taoTestTakerGroupIdentifier = 'tao-test-taker-group-id',
            $clientId = 'client-id',
            $originalIssuer = 'original-issuer',
            $ags = ['ags1', 'ags2', 'ags3'],
            $attempt = 1,
            null,
            $locale = 'pt-br',
        ];

        $this->deliveryExecutionFactoryMock
            ->expects(self::once())
            ->method('createDeliveryExecution')
            ->with(...$deliveryExecutionParams)
            ->willReturn($deliveryExecutionMock);

        $this->assessmentItemsGetterMock
            ->expects(self::once())
            ->method('getScorableItems')
            ->with(
                $taoDeliveryId,
                'tenant-id',
                $assessmentResultPath
            )
            ->willReturn($scorableItems = $this->createStub(AssessmentItemCollection::class));

        $this->deliveryExecutionItemProcessorMock
            ->expects(self::once())
            ->method('processItems')
            ->with('tenant-id', $deliveryExecutionMock, $scorableItems);

        $this->deliveryExecutionStorerMock
            ->expects(self::once())
            ->method('store')
            ->with($deliveryExecutionMock);

        $this->responseHandlerCheckerMock
            ->expects(self::once())
            ->method('hasActiveResponseHandler')
            ->with(
                $deliveryMock,
                'tenant-id'
            )
            ->willReturn(false);

        $this->deliveryExecutionStatusUpdaterMock
            ->expects(self::once())
            ->method('updateStatusToCompleted')
            ->with($deliveryExecutionMock);

        self::assertSame(
            $deliveryExecutionMock,
            $this->subject->create(
                $deliveryMock,
                'tenant-id',
                $taoDeliveryExecutionIdentifier,
                $taoTestTakerIdentifier,
                $attempt,
                $locale,
                $taoTestTakerGroupIdentifier,
                $clientId,
                $originalIssuer,
                $ags
            )
        );
    }
}
