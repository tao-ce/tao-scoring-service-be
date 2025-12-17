<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Exception;

use App\Domain\Exception\DeliveryNotFoundException;
use PHPUnit\Framework\TestCase;

class DeliveryDoesNotFoundExceptionTest extends TestCase
{
    public function testGetByTaoIdentifier(): void
    {
        $exception = DeliveryNotFoundException::fromFindByTaoIdentifier('taoDeliveryId', 'tenant-1');
        self::assertInstanceOf(DeliveryNotFoundException::class, $exception);
        self::assertSame(
            'Delivery with ID `taoDeliveryId` does not exist at tenant `tenant-1`',
            $exception->getMessage()
        );
    }
}
