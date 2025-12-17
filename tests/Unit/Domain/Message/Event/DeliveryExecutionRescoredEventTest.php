<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Message\Event;

use App\Domain\Message\Event\DeliveryExecutionRescoredEvent;
use App\Event\Exception\EventHandlingException;
use PHPUnit\Framework\TestCase;

class DeliveryExecutionRescoredEventTest extends TestCase
{
    private const TENANT_ID = 'tenant-1';

    public function testItFailsIfTenantIdIsEmpty(): void
    {
        $this->expectException(EventHandlingException::class);
        $this->expectExceptionMessage('Tenant ID cannot be empty');

        new DeliveryExecutionRescoredEvent('', 12345);
    }

    public function getGetTenantId(): void
    {
        $message = new DeliveryExecutionRescoredEvent(self::TENANT_ID, 12345);
        $this->assertSame(self::TENANT_ID, $message->getTenantId());
    }

    public function testGetDeliveryExecutionId(): void
    {
        $message = new DeliveryExecutionRescoredEvent(self::TENANT_ID, 12345);
        $this->assertSame(12345, $message->getTaoDeliveryExecutionId());
    }
}
