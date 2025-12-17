<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Exception;

use App\Domain\Exception\DeliveryExecutionNotFoundException;
use PHPUnit\Framework\TestCase;

class DeliveryExecutionNotFoundExceptionTest extends TestCase
{
    public function testFromFindByTaoIdentifier(): void
    {
        $exception = DeliveryExecutionNotFoundException::fromFindByTaoIdentifier('taoId', 'tenant-1');
        $this->assertInstanceOf(DeliveryExecutionNotFoundException::class, $exception);
        $this->assertSame(
            'Delivery execution with TAO identifier "taoId" does not exist at tenant "tenant-1"',
            $exception->getMessage()
        );
    }

    public function testFromFindById(): void
    {
        $exception = DeliveryExecutionNotFoundException::fromFindById(1, 'tenant-1');
        $this->assertInstanceOf(DeliveryExecutionNotFoundException::class, $exception);
        $this->assertSame(
            'Delivery execution with ID "1" does not exist at tenant "tenant-1"',
            $exception->getMessage()
        );
    }
}
