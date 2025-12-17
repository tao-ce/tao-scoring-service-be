<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Gateway\Exception;

use App\Gateway\Exception\ScoringEngineGatewayException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use PHPUnit\Util\Exception;


class ScoringEngineGatewayExceptionTest extends TestCase
{
    public function testUnrecoverable(): void
    {
        $this->expectException(ScoringEngineGatewayException::class);
        $this->expectExceptionMessage('Failed to send a request with body foo=1&bar=2&baz=3 to qux: quux');

        try {
            throw ScoringEngineGatewayException::unrecoverable(
                ['foo' => 1, 'bar' => 2, 'baz' => 3],
                'qux',
                new Exception('quux', 123)
            );
        } catch (ScoringEngineGatewayException $exception) {
            self::assertFalse($exception->isRecoverable());

            throw $exception;
        }
    }

    public function testRecoverable(): void
    {
        $this->expectException(ScoringEngineGatewayException::class);
        $this->expectExceptionMessage('Unsuccessful attempt to send a request with body foo=1&bar=2&baz=3 to qux: quux');

        try {
            throw ScoringEngineGatewayException::recoverable(
                ['foo' => 1, 'bar' => 2, 'baz' => 3],
                'qux',
                new Exception('quux', 123)
            );
        } catch (ScoringEngineGatewayException $exception) {
            self::assertTrue($exception->isRecoverable());

            throw $exception;
        }
    }

    public function testIsRecoverableReturnsTrue(): void
    {
        /** @var ScoringEngineGatewayException|MockObject $exception */
        $exception = $this->getMockForAbstractClass(ScoringEngineGatewayException::class, [true]);
        self::assertTrue($exception->isRecoverable());
    }

    public function testIsRecoverableReturnsFalse(): void
    {
        /** @var ScoringEngineGatewayException|MockObject $exception */
        $exception = $this->getMockForAbstractClass(ScoringEngineGatewayException::class, [false]);
        self::assertFalse($exception->isRecoverable());
    }
}
