<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Exception;

use App\Domain\Entity\Delivery;
use App\Domain\Exception\ResponseHandlerNotFoundException;
use PHPUnit\Framework\TestCase;

class ResponseHandlerNotFoundExceptionTest extends TestCase
{
    public function testFromFindByDeliveryAndTenant(): void
    {
        $this->expectException(ResponseHandlerNotFoundException::class);
        $this->expectExceptionMessage('[T:bar] Response Handler for Delivery with ID `foo` does not exist');

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('foo');

        throw ResponseHandlerNotFoundException::fromFindByDeliveryAndTenant($deliveryMock, 'bar');
    }

    public function testFromFindByDeliveryAndTenantNullDelivery(): void
    {
        $this->expectException(ResponseHandlerNotFoundException::class);
        $this->expectExceptionMessage('[T:foo] Default Response Handler does not exist');

        throw ResponseHandlerNotFoundException::fromFindByDeliveryAndTenant(null, 'foo');
    }

    public function testFromFindByIdAndTenant(): void
    {
        $this->expectException(ResponseHandlerNotFoundException::class);
        $this->expectExceptionMessage('[T:foo] Response Handler with ID `123` does not exist');

        throw ResponseHandlerNotFoundException::fromFindByIdAndTenant(123, 'foo');
    }
}
