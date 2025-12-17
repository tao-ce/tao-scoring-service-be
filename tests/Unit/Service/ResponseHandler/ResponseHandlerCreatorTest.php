<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\ResponseHandler;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\ResponseHandler;
use App\Domain\Exception\DeliveryNotFoundException;
use App\Domain\Exception\ResponseHandlerNotFoundException;
use App\Factory\ResponseHandlerFactory;
use App\Repository\DeliveryRepository;
use App\Repository\ResponseHandlerRepository;
use App\Service\ResponseHandler\ResponseHandlerAlreadyExistsException;
use App\Service\ResponseHandler\ResponseHandlerCreator;
use App\Service\ResponseHandler\ResponseHandlerProcessingRulesValidator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class ResponseHandlerCreatorTest extends TestCase
{
    private const PROCESSING_RULES = [['engine' => 'manual']];

    /** @var DeliveryRepository|MockObject */
    private MockObject $deliveryRepositoryMock;

    /** @var ResponseHandlerProcessingRulesValidator|MockObject */
    private MockObject $processingRulesValidatorMock;

    /** @var ResponseHandlerFactory|MockObject */
    private MockObject $responseHandlerFactoryMock;

    /** @var ResponseHandlerRepository|MockObject */
    private MockObject $responseHandlerRepositoryMock;

    private ResponseHandlerCreator $subject;

    protected function setUp(): void
    {
        $this->deliveryRepositoryMock = $this->createMock(DeliveryRepository::class);
        $this->processingRulesValidatorMock = $this->createMock(ResponseHandlerProcessingRulesValidator::class);
        $this->responseHandlerFactoryMock = $this->createMock(ResponseHandlerFactory::class);
        $this->responseHandlerRepositoryMock = $this->createMock(ResponseHandlerRepository::class);

        $this->subject = new ResponseHandlerCreator(
            $this->deliveryRepositoryMock,
            $this->processingRulesValidatorMock,
            $this->responseHandlerFactoryMock,
            $this->responseHandlerRepositoryMock,
            $this->createMock(LoggerInterface::class)
        );
    }

    public function testItCreatesMatchAllResponseHandler(): void
    {
        $this->deliveryRepositoryMock
            ->expects(self::never())
            ->method('findByTaoIdentifier');

        $this->responseHandlerRepositoryMock
            ->expects(self::once())
            ->method('findByDeliveryAndTenant')
            ->with(null, 'tenant-id')
            ->willThrowException(new ResponseHandlerNotFoundException());

        $this->processingRulesValidatorMock
            ->expects(self::once())
            ->method('validate')
            ->with(self::PROCESSING_RULES);

        $responseHandlerMock = $this->createMock(ResponseHandler::class);

        $this->responseHandlerFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with(null, self::PROCESSING_RULES, 'tenant-id')
            ->willReturn($responseHandlerMock);

        $this->responseHandlerRepositoryMock
            ->expects(self::once())
            ->method('persist')
            ->with($responseHandlerMock);

        $this->responseHandlerRepositoryMock
            ->expects(self::once())
            ->method('flush');

        $result = $this->subject->create('*', self::PROCESSING_RULES, 'tenant-id');

        self::assertSame($responseHandlerMock, $result);
    }

    public function testItCreatesDeliveryBasedResponseHandler(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);

        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('findByTaoIdentifier')
            ->with('delivery-id')
            ->willReturn($deliveryMock);

        $this->responseHandlerRepositoryMock
            ->expects(self::once())
            ->method('findByDeliveryAndTenant')
            ->with($deliveryMock, 'tenant-id')
            ->willThrowException(new ResponseHandlerNotFoundException());

        $this->processingRulesValidatorMock
            ->expects(self::once())
            ->method('validate')
            ->with(self::PROCESSING_RULES);

        $responseHandlerMock = $this->createMock(ResponseHandler::class);

        $this->responseHandlerFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with($deliveryMock, self::PROCESSING_RULES, 'tenant-id')
            ->willReturn($responseHandlerMock);

        $this->responseHandlerRepositoryMock
            ->expects(self::once())
            ->method('persist')
            ->with($responseHandlerMock);

        $this->responseHandlerRepositoryMock
            ->expects(self::once())
            ->method('flush');

        $result = $this->subject->create('delivery-id', self::PROCESSING_RULES, 'tenant-id');

        self::assertSame($responseHandlerMock, $result);
    }

    public function testItThrowsExceptionOnResponseHandlerDuplicate(): void
    {
        $this->expectException(ResponseHandlerAlreadyExistsException::class);
        $this->expectExceptionMessage('Default Response Handler already exist');

        $this->deliveryRepositoryMock
            ->expects(self::never())
            ->method('findByTaoIdentifier');

        $this->responseHandlerRepositoryMock
            ->expects(self::once())
            ->method('findByDeliveryAndTenant')
            ->with(null, 'tenant-id');

        $this->processingRulesValidatorMock
            ->expects(self::never())
            ->method('validate');

        $this->responseHandlerFactoryMock
            ->expects(self::never())
            ->method('create');

        $this->responseHandlerRepositoryMock
            ->expects(self::never())
            ->method('persist');

        $this->responseHandlerRepositoryMock
            ->expects(self::never())
            ->method('flush');

        $this->subject->create('*', self::PROCESSING_RULES, 'tenant-id');
    }

    public function testItThrowsExceptionIfTargetDeliveryDoesNotExist(): void
    {
        $this->expectException(DeliveryNotFoundException::class);

        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('findByTaoIdentifier')
            ->with('delivery-id', 'tenant-id')
            ->willThrowException(
                DeliveryNotFoundException::fromFindByTaoIdentifier('delivery-id','tenant-id')
            );

        $this->responseHandlerRepositoryMock
            ->expects(self::never())
            ->method('findByDeliveryAndTenant');

        $this->processingRulesValidatorMock
            ->expects(self::never())
            ->method('validate');

        $this->responseHandlerFactoryMock
            ->expects(self::never())
            ->method('create');

        $this->responseHandlerRepositoryMock
            ->expects(self::never())
            ->method('persist');

        $this->responseHandlerRepositoryMock
            ->expects(self::never())
            ->method('flush');

        $this->subject->create('delivery-id', self::PROCESSING_RULES, 'tenant-id');
    }
}
