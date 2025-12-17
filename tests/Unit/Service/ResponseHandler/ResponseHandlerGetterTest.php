<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\ResponseHandler;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\ResponseHandler;
use App\Domain\Exception\ResponseHandlerNotFoundException;
use App\Factory\ResponseHandlerFactory;
use App\Repository\ResponseHandlerRepository;
use App\Service\ResponseHandler\ResponseHandlerGetter;
use App\Service\ResponseHandler\ResponseHandlerProcessingRulesValidator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class ResponseHandlerGetterTest extends TestCase
{
    private const DEFAULT_RESPONSE_HANDLER_PROCESSING_RULES = '[{"engine": "manual", "schedule": "* * * * *"}]';
    private ResponseHandlerGetter $responseHandlerGetter;
    private ResponseHandlerFactory $responseHandlerFactory;
    private ResponseHandlerProcessingRulesValidator $validator;
    private ResponseHandlerRepository|MockObject  $responseHandlerRepositoryMock;
    private LoggerInterface|MockObject $loggerMock;

    protected function setUp(): void
    {
        $this->responseHandlerRepositoryMock = $this->createMock(ResponseHandlerRepository::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->validator = $this->createMock(ResponseHandlerProcessingRulesValidator::class);
        $this->responseHandlerFactory = $this->createMock(ResponseHandlerFactory::class);
        $this->responseHandlerGetter = new ResponseHandlerGetter(
            $this->responseHandlerRepositoryMock,
            $this->responseHandlerFactory,
            $this->validator,
            self::DEFAULT_RESPONSE_HANDLER_PROCESSING_RULES,
            $this->loggerMock
        );
    }

    public function testGeByDeliveryAndTenant(): void
    {
        $responseHandlerMock = $this->createMock(ResponseHandler::class);

        $this->responseHandlerRepositoryMock
            ->expects(self::once())
            ->method('findByDeliveryAndTenant')
            ->willReturn($responseHandlerMock);

        $deliveryMock = $this->createMock(Delivery::class);

        $responseHandler = $this->responseHandlerGetter->getByDeliveryAndTenant($deliveryMock, 'TENANT-ID');

        self::assertSame($responseHandlerMock, $responseHandler);
    }

    public function testGeByDeliveryAndTenantWithLogger(): void
    {
        $responseHandlerMock = $this->createMock(ResponseHandler::class);

        $this->responseHandlerRepositoryMock
            ->expects(self::exactly(2))
            ->method('findByDeliveryAndTenant')
            ->willReturnOnConsecutiveCalls(
                self::returnCallback(static function (): void {
                    throw new ResponseHandlerNotFoundException();
                }),
                $responseHandlerMock
            );

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with('[T:TENANT-ID] Response handler not found with delivery `TAO_IDENTIFIER`', []);

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('TAO_IDENTIFIER');

        $responseHandler = $this->responseHandlerGetter->getByDeliveryAndTenant($deliveryMock, 'TENANT-ID');

        self::assertSame($responseHandlerMock, $responseHandler);
    }
}
