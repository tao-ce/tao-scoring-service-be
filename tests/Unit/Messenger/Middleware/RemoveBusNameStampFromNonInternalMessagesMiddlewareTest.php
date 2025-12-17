<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);


use App\Messenger\Middleware\RemoveBusNameStampFromNonInternalMessagesMiddleware;
use OAT\Library\GraderMessengerBridge\Message\Command\CreateDeliveryCommand;
use OAT\Library\GraderMessengerBridge\Message\Command\CreateResponsesCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\BusNameStamp;

class RemoveBusNameStampFromNonInternalMessagesMiddlewareTest extends TestCase
{
    private RemoveBusNameStampFromNonInternalMessagesMiddleware $subject;

    protected function setUp(): void
    {
        $this->subject = new RemoveBusNameStampFromNonInternalMessagesMiddleware();
    }

    /**
     * @dataProvider nonInternalMessageProvider
     */
    public function testHandleWithNonInternalMessageType($message): void
    {
        $envelope = new Envelope(
            $message,
            [new BusNameStamp('busName')]
        );
        $stackMock = $this->createMock(StackInterface::class);

        $middlewareMock = $this->createMock(MiddlewareInterface::class);
        $middlewareMock
            ->expects($this->once())
            ->method('handle')
            ->with($this->callback(static function (Envelope $envelope) {
                return count($envelope->all(BusNameStamp::class)) === 0;
            }), $stackMock)
            ->willReturn($envelope);


        $stackMock
            ->expects($this->once())
            ->method('next')
            ->willReturn($middlewareMock);

        $this->assertInstanceOf(Envelope::class, $this->subject->handle($envelope, $stackMock));
    }

    public function nonInternalMessageProvider(): array
    {
        return [
            [new CreateDeliveryCommand(
                'tenantId',
                'deliveryId',
                'testTitle',
                'testQtiIdentifier',
                1,
                [],
                'engineName',
            )],
            [new CreateResponsesCommand(
                'tenantId',
                'deliveryId',
                'deliveryExecutionId',
                'testTakerId',
                'engineName',
                null,
                null,
                0
            )],
        ];
    }

    public function testHandleWithInternalMessageType(): void
    {
        $envelope = new Envelope(new \stdClass(), [new BusNameStamp('busName')]);
        $stackMock = $this->createMock(StackInterface::class);

        $middlewareMock = $this->createMock(MiddlewareInterface::class);
        $middlewareMock
            ->expects($this->once())
            ->method('handle')
            ->with($this->callback(static function (Envelope $envelope) {
                return count($envelope->all(BusNameStamp::class)) > 0;
            }), $stackMock)
            ->willReturn($envelope);


        $stackMock
            ->expects($this->once())
            ->method('next')
            ->willReturn($middlewareMock);

        $this->assertInstanceOf(Envelope::class, $this->subject->handle($envelope, $stackMock));
    }
}
