<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Domain\Entity\Delivery;
use App\Factory\ResponseHandlerFactory;
use PHPUnit\Framework\TestCase;

class ResponseHandlerFactoryTest extends TestCase
{
    private const PROCESSING_RULES = [['engine' => 'manual']];

    private ResponseHandlerFactory $subject;

    protected function setUp(): void
    {
        $this->subject = new ResponseHandlerFactory();
    }

    public function testItCanCreateDefaultResponseHandler(): void
    {

        $responseHandler = $this->subject->create(null, self::PROCESSING_RULES, 'tenant-1');

        self::assertNull($responseHandler->getDelivery());
        self::assertSame(self::PROCESSING_RULES, $responseHandler->getProcessingRules());
        self::assertSame('tenant-1', $responseHandler->getTenantId());
    }

    public function testItCanCreateResponseHandlerWithDelivery(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);

        $responseHandler = $this->subject->create($deliveryMock, self::PROCESSING_RULES, 'tenant-1');

        self::assertSame($deliveryMock, $responseHandler->getDelivery());
        self::assertSame(self::PROCESSING_RULES, $responseHandler->getProcessingRules());
        self::assertSame('tenant-1', $responseHandler->getTenantId());
    }
}
