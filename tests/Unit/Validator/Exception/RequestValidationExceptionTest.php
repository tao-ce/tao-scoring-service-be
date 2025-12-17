<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Validator\Exception;

use App\Validator\Exception\RequestValidationException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class RequestValidationExceptionTest extends TestCase
{
    public function testException(): void
    {
        $exception = new RequestValidationException();

        $this->assertInstanceOf(HttpExceptionInterface::class, $exception);
        $this->assertSame(Response::HTTP_BAD_REQUEST, $exception->getStatusCode());
        $this->assertEmpty($exception->getHeaders());
    }
}
