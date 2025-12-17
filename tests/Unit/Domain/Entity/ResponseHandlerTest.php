<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\ResponseHandler;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ResponseHandlerTest extends TestCase
{
    private const PROCESSING_RULES = [['engine' => 'manual']];

    /** @var Delivery|MockObject */
    private $deliveryMock;

    /** @var ResponseHandler */
    private $subject;

    protected function setUp(): void
    {
        $this->deliveryMock = $this->createMock(Delivery::class);

        $this->subject = new ResponseHandler(
            $this->deliveryMock,
            self::PROCESSING_RULES,
            'tenant-1'
        );
    }

    public function testGetId(): void
    {
        self::assertNull($this->subject->getId());
    }

    public function testGetDelivery(): void
    {
        self::assertSame($this->deliveryMock, $this->subject->getDelivery());

        $matchAllResponseHandler = new ResponseHandler(null, self::PROCESSING_RULES, 'tenant-1');
        self::assertNull($matchAllResponseHandler->getDelivery());
    }

    public function testGetSetProcessingRules(): void
    {
        self::assertSame(self::PROCESSING_RULES, $this->subject->getProcessingRules());

        $otherProcessingRules = [['engine' => 'otherEngine']];
        $this->subject->setProcessingRules($otherProcessingRules);
        self::assertSame($otherProcessingRules, $this->subject->getProcessingRules());
    }

    public function testGetTenantId(): void
    {
        self::assertSame('tenant-1', $this->subject->getTenantId());
    }
}
