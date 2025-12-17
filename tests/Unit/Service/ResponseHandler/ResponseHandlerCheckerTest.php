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
use App\Service\ResponseHandler\ResponseHandlerChecker;
use App\Service\ResponseHandler\ResponseHandlerGetter;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class ResponseHandlerCheckerTest extends TestCase
{
    private ResponseHandlerGetter|MockObject $responseHandlerGetterMock;

    private ResponseHandler|MockObject $responseHandler;
    private ResponseHandlerChecker $subject;

    protected function setUp(): void
    {
        $this->responseHandlerGetterMock = $this->createMock(ResponseHandlerGetter::class);
        $this->responseHandler = $this->createMock(ResponseHandler::class);
        $this->subject = new ResponseHandlerChecker($this->responseHandlerGetterMock);
    }

    public function testHasActiveResponseHandler(): void
    {
        $this->responseHandler
            ->method('getProcessingRules')
            ->willReturn([
                [
                    'engine' => 'manual',
                    'schedule' => '* * * * *'
                ]
            ]);

        $this->responseHandlerGetterMock
            ->expects(self::once())
            ->method('getByDeliveryAndTenant')
            ->with(
                ($delivery = $this->createStub(Delivery::class)),
                'tenant-id'
            )
            ->willReturn($this->responseHandler);

        self::assertTrue($this->subject->hasActiveResponseHandler($delivery, 'tenant-id'));
    }

    public function testDoesntHaveResponseHandler(): void
    {
        $this->responseHandlerGetterMock
            ->expects(self::once())
            ->method('getByDeliveryAndTenant')
            ->with(
                ($delivery = $this->createStub(Delivery::class)),
                'tenant-id'
            )
            ->willThrowException(new ResponseHandlerNotFoundException());

        self::assertFalse($this->subject->hasActiveResponseHandler($delivery, 'tenant-id'));
    }
}
