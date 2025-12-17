<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\ResponseHandler;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\ResponseHandler;
use App\Repository\DeliveryRepository;
use App\Service\ResponseHandler\ResponseHandlerInUseChecker;
use App\Service\ResponseHandler\ResponseHandlerInUseException;
use Doctrine\Common\Collections\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ResponseHandlerInUseCheckerTest extends TestCase
{
    /** @var DeliveryRepository|MockObject */
    private $deliveryRepositoryMock;

    private ResponseHandlerInUseChecker $subject;

    protected function setUp(): void
    {
        $this->deliveryRepositoryMock = $this->createMock(DeliveryRepository::class);

        $this->subject = new ResponseHandlerInUseChecker(
            $this->deliveryRepositoryMock
        );
    }

    public function testItDoesNothingIfMatchAllResponseHandlerIsNotInUse(): void
    {
        $responseHandlerMock = $this->createMock(ResponseHandler::class);

        $responseHandlerMock->expects(self::once())->method('getTenantId')->willReturn('tenant-id');
        $responseHandlerMock->expects(self::once())->method('getDelivery')->willReturn(null);

        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('findAllWithoutIndividualResponseHandlerHavingResponses')
            ->with('tenant-id')
            ->willReturn([]);

        $this->subject->ensureResponseHandlerIsNotInUse($responseHandlerMock);
    }

    public function testItDoesNothingIfDeliveryRelatedResponseHandlerIsNotInUse(): void
    {
        $responseHandlerMock = $this->createMock(ResponseHandler::class);
        $deliveryExecutionsMock = $this->createMock(Collection::class);
        $deliveryExecutionsMock->expects(self::once())->method('count')->willReturn(0);
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->expects(self::once())->method('getDeliveryExecutions')->willReturn($deliveryExecutionsMock);

        $responseHandlerMock->expects(self::exactly(2))->method('getDelivery')->willReturn($deliveryMock);

        $this->subject->ensureResponseHandlerIsNotInUse($responseHandlerMock);
    }

    public function testItThrowsExceptionIfMatchAllResponseHandlerIsInUse(): void
    {
        $numDeliveriesUsingResponseHandler = random_int(1, 10);

        $this->expectException(ResponseHandlerInUseException::class);
        $this->expectExceptionMessage(
            sprintf(
                'Default response handler is currently in use by %d delivery(-ies)',
                $numDeliveriesUsingResponseHandler
            )
        );
        $responseHandlerMock = $this->createMock(ResponseHandler::class);

        $responseHandlerMock->expects(self::once())->method('getTenantId')->willReturn('tenant-id');
        $responseHandlerMock->expects(self::once())->method('getDelivery')->willReturn(null);

        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('findAllWithoutIndividualResponseHandlerHavingResponses')
            ->with('tenant-id')
            ->willReturn(array_fill(0, $numDeliveriesUsingResponseHandler, $this->createMock(Delivery::class)));

        $this->subject->ensureResponseHandlerIsNotInUse($responseHandlerMock);
    }

    public function testItThrowsExceptionIfDeliveryRelatedResponseHandlerIsInUse(): void
    {
        $taoDeliveryId = 'tao-delivery-id';

        $this->expectException(ResponseHandlerInUseException::class);
        $this->expectExceptionMessage(sprintf('Response handler for delivery with ID `%s` is in use', $taoDeliveryId));

        $responseHandlerMock = $this->createMock(ResponseHandler::class);
        $deliveryExecutionsMock = $this->createMock(Collection::class);
        $deliveryExecutionsMock->expects(self::once())->method('count')->willReturn(random_int(1, 10));
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->expects(self::once())->method('getDeliveryExecutions')->willReturn($deliveryExecutionsMock);
        $deliveryMock->expects(self::once())->method('getTaoIdentifier')->willReturn($taoDeliveryId);

        $responseHandlerMock->expects(self::exactly(2))->method('getDelivery')->willReturn($deliveryMock);

        $this->subject->ensureResponseHandlerIsNotInUse($responseHandlerMock);
    }
}
