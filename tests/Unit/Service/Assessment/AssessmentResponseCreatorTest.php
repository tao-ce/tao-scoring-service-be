<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Assessment;

use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentResult\Factory\AssessmentResponseFactory;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Service\Assessment\AssessmentItemResponseFormat;
use App\Service\Assessment\AssessmentResponseCreator;
use League\Flysystem\FilesystemOperator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class AssessmentResponseCreatorTest extends TestCase
{
    private MockObject|AssessmentResponseFactory $assessmentResponseFactoryMock;
    private MockObject|AssessmentItemResponseFormat $assessmentItemResponseFormatMock;
    private MockObject|FilesystemOperator $deliveryExecutionUploadsStorageMock;
    private AssessmentResponseCreator $assessmentResponseCreator;

    protected function setUp(): void
    {
        $this->assessmentResponseFactoryMock = $this->createMock(AssessmentResponseFactory::class);
        $this->assessmentItemResponseFormatMock = $this->createMock(AssessmentItemResponseFormat::class);
        $this->deliveryExecutionUploadsStorageMock = $this->createMock(FilesystemOperator::class);

        $this->assessmentResponseCreator = new AssessmentResponseCreator(
            $this->assessmentResponseFactoryMock,
            $this->deliveryExecutionUploadsStorageMock,
            $this->assessmentItemResponseFormatMock
        );
    }

    public function testCreateResponseFromWithoutPathAndFormat(): void
    {
        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);

        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);
        $assessmentResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $this->assessmentItemResponseFormatMock
            ->expects(self::once())
            ->method('validateDownloadUrl')
            ->with($assessmentResponseMock)
            ->willReturn(false);

        $this->assessmentItemResponseFormatMock
            ->expects(self::once())
            ->method('getFormatFromItem')
            ->with($assessmentItemMock, 'IDENTIFIER')
            ->willReturn(null);

        $response = $this->assessmentResponseCreator->createResponseFrom(
            $assessmentItemMock,
            $assessmentResponseMock
        );

        self::assertNull($response);
    }

    public function testCreateResponseFromWithWrongPath(): void
    {
        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);

        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);
        $assessmentResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');
        $assessmentResponseMock->method('getResponse')->willReturn('RESPONSE');

        $this->assessmentItemResponseFormatMock
            ->expects(self::once())
            ->method('validateDownloadUrl')
            ->with($assessmentResponseMock)
            ->willReturn(true);

        $response = $this->assessmentResponseCreator->createResponseFrom(
            $assessmentItemMock,
            $assessmentResponseMock
        );

        self::assertNull($response);
    }

    public function testCreateResponseFromWithPathAndNotMimeType(): void
    {
        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);

        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);
        $assessmentResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');
        $assessmentResponseMock->method('getResponse')->willReturn('file.pdf,bucket_path,path,download_url,http://url/path');

        $this->assessmentItemResponseFormatMock
            ->expects(self::once())
            ->method('validateDownloadUrl')
            ->with($assessmentResponseMock)
            ->willReturn(true);

        $this->deliveryExecutionUploadsStorageMock->method('mimeType')->willReturn('text/plain');
        $this->deliveryExecutionUploadsStorageMock->method('read')->willReturn('path');

        $responseMockFromFactory = $this->createMock(AssessmentResponse::class);

        $this->assessmentResponseFactoryMock
            ->expects(self::once())
            ->method('createFileResponse')
            ->with('IDENTIFIER', 'file.pdf', 'text/plain', 'path')
            ->willReturn($responseMockFromFactory);

        $response = $this->assessmentResponseCreator->createResponseFrom(
            $assessmentItemMock,
            $assessmentResponseMock
        );

        self::assertSame($responseMockFromFactory, $response);
    }

    public function testCreateResponseFromWithPath(): void
    {
        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);

        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);
        $assessmentResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');
        $assessmentResponseMock->method('getResponse')->willReturn('file.pdf,bucket_path,path,download_url,http://url/path');

        $this->assessmentItemResponseFormatMock
            ->expects(self::once())
            ->method('validateDownloadUrl')
            ->with($assessmentResponseMock)
            ->willReturn(true);

        $this->deliveryExecutionUploadsStorageMock->method('mimeType')->willReturn('application/json');
        $this->deliveryExecutionUploadsStorageMock->method('read')->willReturn('path');


        $responseMockFromFactory = $this->createMock(AssessmentResponse::class);

        $this->assessmentResponseFactoryMock
            ->expects(self::once())
            ->method('createFileResponse')
            ->with('IDENTIFIER', 'file.pdf', 'application/json', 'path')
            ->willReturn($responseMockFromFactory);

        $response = $this->assessmentResponseCreator->createResponseFrom(
            $assessmentItemMock,
            $assessmentResponseMock
        );

        self::assertSame($responseMockFromFactory, $response);
    }

    public function testCreateResponseFromWithFormat(): void
    {
        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);

        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);
        $assessmentResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');
        $assessmentResponseMock->method('getResponse')->willReturn('RESPONSE');

        $this->assessmentItemResponseFormatMock
            ->expects(self::once())
            ->method('validateDownloadUrl')
            ->with($assessmentResponseMock)
            ->willReturn(false);

        $this->assessmentItemResponseFormatMock
            ->expects(self::once())
            ->method('getFormatFromItem')
            ->with($assessmentItemMock, 'IDENTIFIER')
            ->willReturn('text/html');

        $responseMockFromFactory = $this->createMock(AssessmentResponse::class);

        $this->assessmentResponseFactoryMock
            ->expects(self::once())
            ->method('createResponseEncode')
            ->with('IDENTIFIER', 'text/html', 'RESPONSE')
            ->willReturn($responseMockFromFactory);

        $response = $this->assessmentResponseCreator->createResponseFrom(
            $assessmentItemMock,
            $assessmentResponseMock
        );

        self::assertSame($responseMockFromFactory, $response);
    }
}
