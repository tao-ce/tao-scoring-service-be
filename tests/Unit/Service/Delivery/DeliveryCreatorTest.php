<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\DeliveryExecution;

use App\Factory\DeliveryFactory;
use App\Repository\DeliveryRepository;
use App\Service\Delivery\DeliveryCreator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class DeliveryCreatorTest extends TestCase
{
    private DeliveryRepository|MockObject  $deliveryRepositoryMock;
    private MockObject|LoggerInterface $loggerMock;
    private DeliveryCreator $subject;

    protected function setUp(): void
    {
        $this->subject = new DeliveryCreator(
            new DeliveryFactory(),
            $this->deliveryRepositoryMock = $this->createMock(DeliveryRepository::class),
            $this->loggerMock = $this->createMock(LoggerInterface::class)
        );
    }

    public function testCreateDelivery(): void
    {
        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('persist');
        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('flush');
        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with(
                '[T:construct-1] Delivery `taoDeliveryId` of test `testQtiIdentifier` with title `testTitle` has been created in database',
                self::anything()
            );

        $params = [
            $taoDeliveryId      = "taoDeliveryId",
            $testTitle          = "testTitle",
            $testQtiIdentifier  = "testQtiIdentifier",
            $tenantId           = 'construct-1',
            $defaultLocale      = 'en_EN',
            ['manual']
        ];

        $delivery = $this->subject->createDelivery(...$params);

        self::assertSame($taoDeliveryId, $delivery->getTaoIdentifier());
        self::assertSame($testTitle, $delivery->getTestTitle());
        self::assertSame($testQtiIdentifier, $delivery->getTestQtiIdentifier());
        self::assertSame($tenantId, $delivery->getTenantId());
        self::assertSame($defaultLocale, $delivery->getDefaultLocale());
        self::assertTrue($delivery->isEligible('manual'));
    }
}
