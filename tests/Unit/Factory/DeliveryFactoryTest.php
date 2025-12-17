<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Factory\DeliveryFactory;
use PHPUnit\Framework\TestCase;

class DeliveryFactoryTest extends TestCase
{
    private DeliveryFactory $subject;

    protected function setUp(): void
    {
        $this->subject = new DeliveryFactory();
    }

    public function testItCanCreateDelivery(): void
    {
        $params = [
            $taoDeliveryIdentifier  = 'deliveryId',
            $testTitle              = 'testTitle',
            $testQtiIdentifier      = 'testQtiIdentifier',
            $tenant                 = 'tenant-1',
            $defaultLocale          = 'defaultLocale',
        ];

        $delivery = $this->subject->createDelivery(...$params);

        $this->assertSame('tenant-1', $delivery->getTenantId());
        $this->assertSame($taoDeliveryIdentifier, $delivery->getTaoIdentifier());
        $this->assertSame($testTitle, $delivery->getTestTitle());
        $this->assertSame($testQtiIdentifier, $delivery->getTestQtiIdentifier());
        $this->assertSame($tenant, $delivery->getTenantId());
        $this->assertSame($defaultLocale, $delivery->getDefaultLocale());
        $this->assertFalse($delivery->isEligible('foo'));
    }
}
