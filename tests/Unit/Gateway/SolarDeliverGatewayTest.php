<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Gateway;

use App\Gateway\SolarDeliverGateway;
use League\Flysystem\FilesystemOperator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class SolarDeliverGatewayTest extends TestCase
{
    private const TENANT_ID = 'solar';
    private const DELIVERY_ID = 'delivery-id';
    private const DELIVERY_EXECUTION_ID = 'some id#delivery#execution#id#';

    private SolarDeliverGateway $subject;
    private HttpClientInterface|MockObject $httpClientMock;
    private LoggerInterface|MockObject $loggerMock;
    private FilesystemOperator|MockObject $qtiDeliveryResultXmlsStorageMock;

    protected function setUp(): void
    {
        $this->qtiDeliveryResultXmlsStorageMock = $this->createMock(FilesystemOperator::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new SolarDeliverGateway(
            $this->qtiDeliveryResultXmlsStorageMock,
            $this->loggerMock
        );
    }

    public function testDownloadAssessmentResultXml(): void
    {
        $expectedStoragePath = self::DELIVERY_EXECUTION_ID . '.xml';

        $actualStoragePath = $this->subject->downloadAssessmentResultXml(
            self::TENANT_ID,
            self::DELIVERY_ID,
            self::DELIVERY_EXECUTION_ID
        );

        self::assertSame($expectedStoragePath, $actualStoragePath);
    }

    /**
     * @dataProvider providerPaths
     */
    public function testGetStoragePath(string $deliveryId, string $deliveryExecutionId, string $expected): void
    {
        self::assertSame(
            $expected,
            $this->subject->getStoragePath($deliveryId, $deliveryExecutionId)
        );
    }

    public function providerPaths(): array
    {
        return [
            'simple-string' => ['delivery-id', 'delivery-execution-id', 'delivery-execution-id.xml'],
            'with-spaces' => ['delivery id', 'delivery execution id', 'delivery execution id.xml'],
            'with-special-characters' => [
                'delivery+(/$#):id',
                'delivery{execution}"id',
                'delivery{execution}"id.xml'
            ]
        ];
    }
}
