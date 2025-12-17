<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace Tests\App\Unit\Command;

use App\Command\DeliveryExecutionFinishedCommand;
use App\Factory\MessageFactory;
use App\MessageHandler\Event\DeliveryExecutionFinishedEventHandler;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\MessageBusInterface;

class DeliveryExecutionFinishedCommandTest extends TestCase
{
    protected const ARGUMENT_TENANT_ID = 'tenantId';
    protected const ARGUMENT_DELIVERY_ID = 'deliveryId';
    protected const ARGUMENT_DELIVER_EXECUTION_ID = 'deliveryExecutionId';
    protected const ARGUMENT_TEST_TAKER_ID = 'testTakerId';
    private const OPTION_USE_MESSENGER = '--use-messenger';

    private DeliveryExecutionFinishedEventHandler|MockObject $handlerMock;
    private MessageBusInterface|MockObject $messageBusMock;
    private CommandTester $commandTester;
    
    protected function setUp(): void
    {
        $this->handlerMock = $this->createMock(DeliveryExecutionFinishedEventHandler::class);
        $this->messageBusMock = $this->createMock(MessageBusInterface::class);
        
        $command = new DeliveryExecutionFinishedCommand(
            $this->handlerMock,
            $this->messageBusMock,
            new MessageFactory()
        );
        
        $application = new Application();
        $application->add($command);
        
        $createUserCommand = $application->find(DeliveryExecutionFinishedCommand::NAME);
        $this->commandTester = new CommandTester($createUserCommand);
    }
    
    public function testSuccess(): void
    {
        $this->messageBusMock
            ->expects(self::never())
            ->method('dispatch');
        $this->handlerMock
            ->expects(self::once())
            ->method('__invoke');
        
        $this->commandTester->execute([
            self::ARGUMENT_TENANT_ID => 'foo',
            self::ARGUMENT_DELIVERY_ID => 'bar',
            self::ARGUMENT_DELIVER_EXECUTION_ID => 'baz',
            self::ARGUMENT_TEST_TAKER_ID => 'qux'
        ]);
        
        $display = $this->commandTester->getDisplay();
        self::assertStringContainsString('Message handled', $display);
        
        self::assertSame(Command::SUCCESS, $this->commandTester->getStatusCode());
    }
    
    public function testFail(): void
    {
        $this->messageBusMock
            ->expects(self::never())
            ->method('dispatch');
        $this->handlerMock
            ->expects(self::once())
            ->method('__invoke')
            ->willThrowException(new \Exception('foo'));
        
        $this->commandTester->execute([
            self::ARGUMENT_TENANT_ID => 'foo',
            self::ARGUMENT_DELIVERY_ID => 'bar',
            self::ARGUMENT_DELIVER_EXECUTION_ID => 'baz',
            self::ARGUMENT_TEST_TAKER_ID => 'qux'
        ]);
        
        $display = $this->commandTester->getDisplay();
        self::assertStringContainsString('foo', $display);
        
        self::assertSame(Command::FAILURE, $this->commandTester->getStatusCode());
    }
    
    public function testSuccessMessenger(): void
    {
        $this->messageBusMock
            ->expects(self::once())
            ->method('dispatch')
            ->willReturnCallback(function ($envelope) {
                return $envelope;
            });
        $this->handlerMock
            ->expects(self::never())
            ->method('__invoke');
        
        $this->commandTester->execute([
            self::ARGUMENT_TENANT_ID => 'foo',
            self::ARGUMENT_DELIVERY_ID => 'bar',
            self::ARGUMENT_DELIVER_EXECUTION_ID => 'baz',
            self::ARGUMENT_TEST_TAKER_ID => 'qux',
            self::OPTION_USE_MESSENGER => null,
        ]);
        
        $display = $this->commandTester->getDisplay();
        self::assertStringContainsString('Scheduled for asynchronous handling', $display);
        
        self::assertSame(Command::SUCCESS, $this->commandTester->getStatusCode());
    }
    
    public function testSuccessMessengerFail(): void
    {
        $this->messageBusMock
            ->expects(self::once())
            ->method('dispatch')
            ->willThrowException(new \Exception('foo'));
        $this->handlerMock
            ->expects(self::never())
            ->method('__invoke');
        
        $this->commandTester->execute([
            self::ARGUMENT_TENANT_ID => 'foo',
            self::ARGUMENT_DELIVERY_ID => 'bar',
            self::ARGUMENT_DELIVER_EXECUTION_ID => 'baz',
            self::ARGUMENT_TEST_TAKER_ID => 'qux',
            self::OPTION_USE_MESSENGER => null,
        ]);
        
        $display = $this->commandTester->getDisplay();
        self::assertStringContainsString('foo', $display);
        
        self::assertSame(Command::FAILURE, $this->commandTester->getStatusCode());
    }
}
