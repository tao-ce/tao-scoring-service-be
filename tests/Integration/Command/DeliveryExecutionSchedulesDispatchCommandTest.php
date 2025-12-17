<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Command;

use App\Command\DeliveryExecutionSchedulesDispatchCommand;
use App\Service\DeliveryExecution\DeliveryExecutionSchedulesDispatcher;
use Exception;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class DeliveryExecutionSchedulesDispatchCommandTest extends KernelTestCase
{
    /** @var DeliveryExecutionSchedulesDispatcher|MockObject */
    private DeliveryExecutionSchedulesDispatcher $deliveryExecutionSchedulesDispatcherMock;
    private CommandTester $commandTester;

    protected function setUp(): void
    {
        $this->deliveryExecutionSchedulesDispatcherMock = $this->createMock(DeliveryExecutionSchedulesDispatcher::class);

        $kernel = self::bootKernel();

        $application = new Application($kernel);
        $application->add(
            new DeliveryExecutionSchedulesDispatchCommand($this->deliveryExecutionSchedulesDispatcherMock)
        );

        $command = $application->find('ss:delivery-execution:schedules-dispatch');
        $this->commandTester = new CommandTester($command);
    }

    public function testExecuteThrowError(): void
    {
        $this->deliveryExecutionSchedulesDispatcherMock
            ->expects(self::once())
            ->method('dispatchSchedules')
            ->with(100)
            ->willThrowException(new Exception('Error'));

        self::assertSame(1, $this->commandTester->execute([]));
        self::assertSame("Error\n", $this->commandTester->getDisplay());
    }

    public function testExecuteWithoutLimit(): void
    {
        $this->deliveryExecutionSchedulesDispatcherMock
            ->expects(self::once())
            ->method('dispatchSchedules')
            ->with(100)
            ->willReturn(1);

        self::assertSame(0, $this->commandTester->execute([]));
        self::assertSame("Total schedules dispatched: 1\n", $this->commandTester->getDisplay());
    }

    public function testExecuteWithLimit(): void
    {
        $this->deliveryExecutionSchedulesDispatcherMock
            ->expects(self::once())
            ->method('dispatchSchedules')
            ->with(10)
            ->willReturn(5);

        self::assertSame(0, $this->commandTester->execute(['--limit' => 10]));
        self::assertSame("Total schedules dispatched: 5\n", $this->commandTester->getDisplay());
    }
}
