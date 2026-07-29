<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler\DataPolicy;

use App\MessageHandler\DataPolicy\RemovalRequestMessageHandler;
use App\Messenger\Message\DataPolicy\RemovalConfirmationMessage;
use App\Messenger\Message\DataPolicy\RemovalRequestMessage;
use App\Service\DataPolicy\DataPolicyTestResultsCleanerInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class RemovalRequestMessageHandlerTest extends TestCase
{
    public function testDispatchesRemovedOnSuccess(): void
    {
        $pg = $this->createMock(DataPolicyTestResultsCleanerInterface::class);

        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::once())
            ->method('dispatch')
            ->with(self::callback(static function ($msg) {
                return $msg instanceof RemovalConfirmationMessage && $msg->status === 'removed';
            }))
            ->willReturnCallback(static function ($msg) {
                return new Envelope($msg);
            });

        $handler = new RemovalRequestMessageHandler($pg, $bus);

        $handler(new RemovalRequestMessage(
            tenantId: 't',
            dataSubjectRawId: 'u',
            uniqueId: 'id',
            ownerApp: RemovalRequestMessage::ALLOWED_OWNER_APP,
            storageType: 'elasticsearch',
            metadata: ['deliveryExecutions' => ['de1']],
            policyId: 'p',
            policyVersion: '1',
        ));
    }

    public function testNonOwnerEarlyReturnDoesNotCallCleanerOrDispatch(): void
    {
        $pg = $this->createMock(DataPolicyTestResultsCleanerInterface::class);
        $pg->expects(self::never())->method('deleteDeliveryExecutions');

        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::never())->method('dispatch');

        $handler = new RemovalRequestMessageHandler($pg, $bus);

        $handler(new RemovalRequestMessage(
            tenantId: 't',
            dataSubjectRawId: 'u',
            uniqueId: 'id',
            ownerApp: 'someone-else',
            storageType: 'elasticsearch',
            metadata: ['deliveryExecutions' => ['de1']],
            policyId: 'p',
            policyVersion: '1',
        ));
    }

    public function testCleanerInvocationArguments(): void
    {
        $pg = $this->createMock(DataPolicyTestResultsCleanerInterface::class);
        $pg->expects(self::once())
            ->method('deleteDeliveryExecutions')
            ->with('user-123', ['de1', 'de2']);

        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::once())
            ->method('dispatch')
            ->with(self::isInstanceOf(RemovalConfirmationMessage::class))
            ->willReturnCallback(static function ($msg) {
                return new Envelope($msg);
            });

        $handler = new RemovalRequestMessageHandler($pg, $bus);

        $handler(new RemovalRequestMessage(
            tenantId: 't',
            dataSubjectRawId: 'user-123',
            uniqueId: 'req-1',
            ownerApp: RemovalRequestMessage::ALLOWED_OWNER_APP,
            storageType: 'elasticsearch',
            metadata: ['deliveryExecutions' => ['de1', 'de2']],
            policyId: 'p',
            policyVersion: '1',
        ));
    }

    public function testDispatchesFailedWhenCleanerThrows(): void
    {
        $pg = $this->createMock(DataPolicyTestResultsCleanerInterface::class);
        $pg->method('deleteDeliveryExecutions')->willThrowException(new RuntimeException('boom'));

        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::once())
            ->method('dispatch')
            ->with(self::callback(static function ($msg) {
                return $msg instanceof RemovalConfirmationMessage && $msg->status === 'failed';
            }))
            ->willReturnCallback(static function ($msg) {
                return new Envelope($msg);
            });

        $handler = new RemovalRequestMessageHandler($pg, $bus);

        $handler(new RemovalRequestMessage(
            tenantId: 't',
            dataSubjectRawId: 'u',
            uniqueId: 'id',
            ownerApp: RemovalRequestMessage::ALLOWED_OWNER_APP,
            storageType: 'elasticsearch',
            metadata: ['deliveryExecutions' => ['de1']],
            policyId: 'p',
            policyVersion: '1',
        ));
    }
}
