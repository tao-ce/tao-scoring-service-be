<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\DeliveryExecution;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;
use App\Service\Assessment\AssessmentItemsGetter;
use App\Service\Assessment\AssessmentResultDownloader;
use App\Service\DeliveryExecution\DeliveryExecutionStatusUpdater;
use App\Service\DeliveryExecution\DeliveryExecutionStorer;
use App\Service\DeliveryExecution\DeliveryExecutionUpdater;
use App\Service\ItemProcessor\DeliveryExecutionItemUpdater;
use App\Service\ResponseHandler\ResponseHandlerChecker;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class DeliveryExecutionUpdaterTest extends TestCase
{
    /** @var AssessmentResultDownloader|MockObject */
    private AssessmentResultDownloader $assessmentResultDownloaderMock;
    /** @var AssessmentItemsGetter|MockObject */
    private AssessmentItemsGetter $assessmentItemsGetterMock;
    /** @var DeliveryExecutionItemUpdater|MockObject */
    private DeliveryExecutionItemUpdater $deliveryExecutionItemUpdaterMock;
    /** @var DeliveryExecutionStorer|MockObject */
    private DeliveryExecutionStorer $deliveryExecutionStorerMock;
    /** @var ResponseHandlerChecker|MockObject */
    private ResponseHandlerChecker $responseHandlerCheckerMock;
    /** @var DeliveryExecutionStatusUpdater|MockObject */
    private DeliveryExecutionStatusUpdater $deliveryExecutionStatusUpdaterMock;
    private DeliveryExecutionUpdater $deliveryExecutionUpdater;

    protected function setUp(): void
    {
        $this->assessmentResultDownloaderMock = $this->createMock(AssessmentResultDownloader::class);
        $this->assessmentItemsGetterMock = $this->createMock(AssessmentItemsGetter::class);
        $this->deliveryExecutionItemUpdaterMock = $this->createMock(DeliveryExecutionItemUpdater::class);
        $this->deliveryExecutionStorerMock = $this->createMock(DeliveryExecutionStorer::class);
        $this->responseHandlerCheckerMock = $this->createMock(ResponseHandlerChecker::class);
        $this->deliveryExecutionStatusUpdaterMock = $this->createMock(DeliveryExecutionStatusUpdater::class);

        $this->deliveryExecutionUpdater = new DeliveryExecutionUpdater(
            $this->assessmentResultDownloaderMock,
            $this->assessmentItemsGetterMock,
            $this->deliveryExecutionItemUpdaterMock,
            $this->deliveryExecutionStorerMock,
            $this->responseHandlerCheckerMock,
            $this->deliveryExecutionStatusUpdaterMock
        );
    }

    public function testUpdate(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock
            ->method('getTaoIdentifier')
            ->willReturn($taoDeliveryId = 'tao-delivery-id');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock
            ->method('getTaoIdentifier')
            ->willReturn($taoDeliveryExecutionId = 'tao-delivery-execution-id');
        $deliveryExecutionMock
            ->method('getDelivery')
            ->willReturn($deliveryMock);
        $deliveryExecutionMock
            ->expects(self::once())
            ->method('setAssessmentResultPath')
            ->with($assessmentResultPath = '/')
            ->willReturnSelf();
        $deliveryExecutionMock
            ->expects(self::once())
            ->method('setLtiClientId')
            ->with($clientId = 'client-id')
            ->willReturnSelf();
        $deliveryExecutionMock
            ->expects(self::once())
            ->method('setLtiPlatformIssuer')
            ->with($originalIssuer = 'original-issuer')
            ->willReturnSelf();
        $deliveryExecutionMock
            ->expects(self::once())
            ->method('setLtiAgsClaim')
            ->with($ags = ['ags1', 'ags2', 'ags3'])
            ->willReturnSelf();

        $this->assessmentResultDownloaderMock
            ->expects(self::once())
            ->method('download')
            ->with(
                'tenant-id',
                $taoDeliveryId,
                $taoDeliveryExecutionId
            )
            ->willReturn($assessmentResultPath);

        $this->assessmentItemsGetterMock
            ->expects(self::once())
            ->method('getScorableItems')
            ->with(
                $taoDeliveryId,
                'tenant-id',
                $assessmentResultPath
            )
            ->willReturn($scorableItems = $this->createMock(AssessmentItemCollection::class));

        $this->deliveryExecutionItemUpdaterMock
            ->expects(self::once())
            ->method('updateItems')
            ->with(
                'tenant-id',
                $deliveryExecutionMock,
                $scorableItems
            );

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

        $this->deliveryExecutionUpdater->update(
            $deliveryExecutionMock,
            'tenant-id',
            $clientId,
            $originalIssuer,
            $ags
        );
    }
}
