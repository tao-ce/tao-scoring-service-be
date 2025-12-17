<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Assessment;

use App\Gateway\AssessmentResultDownloadGatewayInterface;
use App\Service\Assessment\AssessmentResultDownloader;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class AssessmentResultDownloaderTest extends TestCase
{
    /** @var AssessmentResultDownloadGatewayInterface|MockObject */
    private AssessmentResultDownloadGatewayInterface $assessmentResultDownloadGatewayMock;
    /** @var LoggerInterface|MockObject */
    private LoggerInterface $loggerMock;
    private AssessmentResultDownloader $assessmentResultDownloader;

    protected function setUp(): void
    {
        $this->assessmentResultDownloadGatewayMock = $this->createMock(AssessmentResultDownloadGatewayInterface::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->assessmentResultDownloader = new AssessmentResultDownloader(
            $this->assessmentResultDownloadGatewayMock,
            $this->loggerMock
        );
    }

    public function testDownload(): void
    {

        $this->assessmentResultDownloadGatewayMock
            ->expects(self::once())
            ->method('downloadAssessmentResultXml')
            ->with(
                'tenant-id',
                ($taoDeliveryId = 'tao-delivery-id'),
                ($taoDeliveryExecutionId = 'tao-delivery-execution-id'),
            )
            ->willReturn('/path');

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with(
                '[T:tenant-id] Result XML `tao-delivery-execution-id` of delivery `tao-delivery-id` is downloaded and stored by path `/path`',
                []
            );

        $pathFromDownloader = $this->assessmentResultDownloader->download(
            'tenant-id',
            $taoDeliveryId,
            $taoDeliveryExecutionId
        );

        self::assertSame('/path', $pathFromDownloader);
    }
}
