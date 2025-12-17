<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Exception;

namespace Unit\Domain\Exception;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\ScorableItemNotFoundException;
use PHPUnit\Framework\TestCase;

class ScorableItemNotFoundExceptionTest extends TestCase
{
    public function testFromFindByQtiIdentifier(): void
    {
        $this->expectException(ScorableItemNotFoundException::class);
        $this->expectExceptionMessage('Scorable Item with QTI identifier `foo` does not exist at Delivery Execution with ID `123`');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getId')->willReturn(123);

        throw ScorableItemNotFoundException::fromFindByQtiIdentifier('foo', $deliveryExecutionMock);
    }
}
