<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

final class DeliveryTest extends TestCase
{
    private const TENANT_ID = 'tenant-1';
    private const TAO_IDENTIFIER = 'taoIdentifier';
    private const TEST_TITLE = 'testTitle';
    private const TEST_QTI_IDENTIFIER = 'testQtiIdentifier';
    private const DEFAULT_LOCALE = 'defaultLocale';

    private Delivery $subject;

    protected function setUp(): void
    {
        Carbon::setTestNow(Carbon::createFromTimestamp(0));

        $this->subject = new Delivery(
            self::TAO_IDENTIFIER,
            self::TEST_TITLE,
            self::TEST_QTI_IDENTIFIER,
            self::TENANT_ID,
            self::DEFAULT_LOCALE
        );
    }

    public function testConstructor(): void
    {
        $this->assertInstanceOf(Delivery::class, $this->subject);
    }

    public function testGetId(): void
    {
        self::assertNull($this->subject->getId());
    }

    public function testGetDeliveryId(): void
    {
        $this->assertSame(self::TAO_IDENTIFIER, $this->subject->getTaoIdentifier());
    }

    public function testSetGetTestTitle(): void
    {
        $this->assertSame(self::TEST_TITLE, $this->subject->getTestTitle());
    }

    public function testSetGetTestQtiIdentifier(): void
    {
        $this->assertSame(self::TEST_QTI_IDENTIFIER, $this->subject->getTestQtiIdentifier());
    }

    public function testGetReceivedAtTimestamp(): void
    {
        $this->assertSame(0, $this->subject->getReceivedAtTimestamp());
    }

    public function testGetTenantId(): void
    {
        $this->assertSame(self::TENANT_ID, $this->subject->getTenantId());
    }

    public function testGetDefaultLocale(): void
    {
        $this->assertSame(self::DEFAULT_LOCALE, $this->subject->getDefaultLocale());
    }

    public function testGetSetDeliveryExecutions(): void
    {
        $this->assertCount(0, $this->subject->getDeliveryExecutions());
        $this->subject->addDeliveryExecution($this->createMock(DeliveryExecution::class));
        $this->assertCount(1, $this->subject->getDeliveryExecutions());
    }

    public function testItCanAggregateDeliveryExecutionEntities(): void
    {
        $this->assertCount(0, $this->subject->getDeliveryExecutions());

        /** @var DeliveryExecution $deliveryExecution */
        $deliveryExecution = $this->createMock(DeliveryExecution::class);
        $this->subject->addDeliveryExecution($deliveryExecution);
        $this->assertCount(1, $this->subject->getDeliveryExecutions());
        $this->assertSame(
            $deliveryExecution,
            $this->subject->getDeliveryExecutions()->get(0)
        );
    }

    public function testIsEligible(): void
    {
        $this->assertFalse($this->subject->isEligible($engineName = 'foo'));
        $this->subject->addEligibleEngine($engineName);
        $this->assertTrue($this->subject->isEligible($engineName));
    }

    public function testHasEligibleEngines(): void
    {
        $this->assertFalse($this->subject->hasEligibleEngines());
        $this->subject->addEligibleEngine('foo');
        $this->assertTrue($this->subject->hasEligibleEngines());
    }
}
