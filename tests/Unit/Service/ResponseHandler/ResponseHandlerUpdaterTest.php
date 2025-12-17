<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\ResponseHandler;

use App\Domain\Entity\ResponseHandler;
use App\Repository\ResponseHandlerRepository;
use App\Service\ResponseHandler\ResponseHandlerInUseChecker;
use App\Service\ResponseHandler\ResponseHandlerProcessingRulesValidator;
use App\Service\ResponseHandler\ResponseHandlerUpdater;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class ResponseHandlerUpdaterTest extends TestCase
{
    private const RESPONSE_HANDLER_ID = 1;
    private const PROCESSING_RULES = [['engine' => 'manual']];

    /** @var ResponseHandlerRepository|MockObject */
    private MockObject $responseHandlerRepositoryMock;

    /** @var ResponseHandlerInUseChecker|MockObject */
    private MockObject $responseHandlerInUseCheckerMock;

    /** @var ResponseHandlerProcessingRulesValidator|MockObject */
    private MockObject $processingRulesValidatorMock;

    private ResponseHandlerUpdater $subject;

    protected function setUp(): void
    {
        $this->responseHandlerRepositoryMock = $this->createMock(ResponseHandlerRepository::class);
        $this->responseHandlerInUseCheckerMock = $this->createMock(ResponseHandlerInUseChecker::class);
        $this->processingRulesValidatorMock = $this->createMock(ResponseHandlerProcessingRulesValidator::class);

        $this->subject = new ResponseHandlerUpdater(
            $this->responseHandlerRepositoryMock,
            $this->responseHandlerInUseCheckerMock,
            $this->processingRulesValidatorMock,
            $this->createMock(LoggerInterface::class)
        );
    }

    public function testItUpdatesResponseHandler(): void
    {
        $responseHandlerMock = $this->createMock(ResponseHandler::class);

        $this->responseHandlerRepositoryMock
            ->expects(self::once())
            ->method('findByIdAndTenant')
            ->with(self::RESPONSE_HANDLER_ID, 'tenant-id')
            ->willReturn($responseHandlerMock);

        $this->responseHandlerInUseCheckerMock
            ->expects(self::once())
            ->method('ensureResponseHandlerIsNotInUse')
            ->with($responseHandlerMock);

        $this->processingRulesValidatorMock
            ->expects(self::once())
            ->method('validate')
            ->with(self::PROCESSING_RULES);

        $responseHandlerMock
            ->expects(self::once())
            ->method('setProcessingRules')
            ->with(self::PROCESSING_RULES);

        $this->responseHandlerRepositoryMock
            ->expects(self::once())
            ->method('persist')
            ->with($responseHandlerMock);

        $this->responseHandlerRepositoryMock
            ->expects(self::once())
            ->method('flush');

        $this->subject->update(self::RESPONSE_HANDLER_ID, 'tenant-id', self::PROCESSING_RULES);
    }
}
