<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler;

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

abstract class AbstractMessageHandlerTest extends TestCase
{
    protected const TENANT_ID = 'tenant-id';

    /** @var Connection|MockObject */
    protected $connectionMock;

    /** @var MockObject|LoggerInterface */
    protected $loggerMock;

    protected function setUp(): void
    {
        $this->connectionMock = $this->createMock(Connection::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
    }

    protected function expectHandlingWillBeTerminated(string $errMsg, bool $withPrefix = true): void
    {
        $this->expectException(UnrecoverableMessageHandlingException::class);

        $expectedErrMsg = $errMsg;
        if ($withPrefix) {
            $expectedErrMsg = sprintf('[T:%s] %s', self::TENANT_ID, $expectedErrMsg);
        }
        $this->expectExceptionMessage($expectedErrMsg);

        $this->loggerMock->expects(self::once())->method('error');
        $this->connectionMock->expects(self::once())->method('rollBack');
    }

    abstract protected function handleMessage(array $messageArgs = []): void;
}
