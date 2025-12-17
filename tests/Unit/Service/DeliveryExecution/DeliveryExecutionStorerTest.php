<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\DeliveryExecution;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\DeliveryExecutionStorerException;
use App\Repository\DeliveryExecutionRepository;
use App\Service\DeliveryExecution\DeliveryExecutionStorer;
use Doctrine\DBAL\Driver\Exception as DriverException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class DeliveryExecutionStorerTest extends TestCase
{
    private MockObject|DeliveryExecutionRepository $deliveryExecutionRepositoryMock;
    private MockObject|LoggerInterface $loggerMock;
    private MockObject|DeliveryExecution $deliveryExecutionMock;
    private DeliveryExecutionStorer $deliveryExecutionStorer;

    protected function setUp(): void
    {
        $this->deliveryExecutionRepositoryMock = $this->createMock(DeliveryExecutionRepository::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->deliveryExecutionMock = $this->createMock(DeliveryExecution::class);

        $this->deliveryExecutionStorer = new DeliveryExecutionStorer(
            $this->deliveryExecutionRepositoryMock,
            $this->loggerMock
        );
    }

    public function testStoreThrowException(): void
    {
        $this->deliveryExecutionMock->method('getTenantId')->willReturn('TENANT_ID');

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('persist')
            ->with($this->deliveryExecutionMock)
            ->willThrowException(new Exception('Error SQL'));

        $this->loggerMock
            ->expects(self::once())
            ->method('error')
            ->with('[T:TENANT_ID] Error during storing data to database: Error SQL', []);

        try {
            $this->deliveryExecutionStorer->store(
                $this->deliveryExecutionMock
            );
        } catch (DeliveryExecutionStorerException $exception) {
        }

        self::assertSame('Unable to store in the database with tenant `TENANT_ID`', $exception->getMessage());
        self::assertTrue($exception->isUnrecoverable());
    }

    public function testStoreThrowUniqueConstraintViolationException(): void
    {
        $this->deliveryExecutionMock->method('getTenantId')->willReturn('TENANT_ID');

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('persist')
            ->with($this->deliveryExecutionMock)
            ->willThrowException(
                new UniqueConstraintViolationException(
                    $this->createMock(DriverException::class),
                    null
                )
            );

        $this->loggerMock
            ->expects(self::once())
            ->method('error')
            ->with('[T:TENANT_ID] Error during storing data to database: An exception occurred in the driver: ', []);

        try {
            $this->deliveryExecutionStorer->store(
                $this->deliveryExecutionMock
            );
        } catch (DeliveryExecutionStorerException $exception) {
        }

        self::assertSame('Unable to store in the database with tenant `TENANT_ID`', $exception->getMessage());
        self::assertFalse($exception->isUnrecoverable());
    }

    public function testStore(): void
    {
        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('persist')
            ->with($this->deliveryExecutionMock);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('flush');

        $this->deliveryExecutionStorer->store(
            $this->deliveryExecutionMock
        );
    }
}
