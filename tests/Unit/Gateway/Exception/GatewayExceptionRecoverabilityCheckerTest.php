<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Gateway\Exception;

use App\Gateway\Exception\GatewayExceptionRecoverabilityChecker;
use Exception;
use PHPUnit\Framework\TestCase;

class GatewayExceptionRecoverabilityCheckerTest extends TestCase
{
    /** @var GatewayExceptionRecoverabilityChecker */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new GatewayExceptionRecoverabilityChecker();
    }

    /**
     * @dataProvider exceptionDataProvider
     */
    public function testItRecognizesRecoverableExceptionsProperly(string $message, bool $isRecoverableExpected): void
    {
        $exception = new Exception($message);
        self::assertSame($isRecoverableExpected, $this->subject->isExceptionRecoverable($exception));
    }

    public function exceptionDataProvider(): array
    {
        return [
            [
                'message' => 'generic curl error',
                'isRecoverable' => false
            ],
            [
                'message' => 'cURL error 29: tricky error',
                'isRecoverable' => false
            ],
            [
                'message' => 'cURL error 28: delay or something',
                'isRecoverable' => true
            ],
            [
                'message' => 'cURL error 77: certificate is gone somewhere',
                'isRecoverable' => true
            ]
        ];
    }
}
