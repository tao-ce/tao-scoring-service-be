<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\ResponseHandler;

use App\Domain\Entity\ResponseHandler;
use App\Repository\ResponseHandlerRepository;
use App\Service\ResponseHandler\ResponseHandlerDeleter;
use App\Service\ResponseHandler\ResponseHandlerInUseChecker;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ResponseHandlerDeleterTest extends TestCase
{
    private const RESPONSE_HANDLER_ID = 1;

    /** @var ResponseHandlerRepository|MockObject */
    private $responseHandlerRepositoryMock;

    /** @var ResponseHandlerInUseChecker|MockObject */
    private $responseHandlerInUseChecker;

    private ResponseHandlerDeleter $subject;

    protected function setUp(): void
    {
        $this->responseHandlerRepositoryMock = $this->createMock(ResponseHandlerRepository::class);
        $this->responseHandlerInUseChecker = $this->createMock(ResponseHandlerInUseChecker::class);

        $this->subject = new ResponseHandlerDeleter(
            $this->responseHandlerRepositoryMock,
            $this->responseHandlerInUseChecker,
            $this->createMock(LoggerInterface::class)
        );
    }

    public function testItDeletesResponseHandler(): void
    {
        $responseHandlerMock = $this->createMock(ResponseHandler::class);

        $this->responseHandlerRepositoryMock
            ->expects(self::once())
            ->method('findByIdAndTenant')
            ->with(self::RESPONSE_HANDLER_ID, 'tenant-id')
            ->willReturn($responseHandlerMock);

        $this->responseHandlerInUseChecker
            ->expects(self::once())
            ->method('ensureResponseHandlerIsNotInUse')
            ->with($responseHandlerMock);

        $this->responseHandlerRepositoryMock
            ->expects(self::once())
            ->method('delete')
            ->with($responseHandlerMock);

        $this->responseHandlerRepositoryMock
            ->expects(self::once())
            ->method('flush');

        $this->subject->delete(self::RESPONSE_HANDLER_ID, 'tenant-id');
    }
}
