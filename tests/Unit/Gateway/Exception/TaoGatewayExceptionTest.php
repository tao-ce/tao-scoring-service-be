<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Gateway\Exception;

use App\Gateway\Exception\TaoGatewayException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class TaoGatewayExceptionTest extends TestCase
{
    public function testException(): void
    {
        $this->assertInstanceOf(RuntimeException::class, new TaoGatewayException());
    }
}
