<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Messenger\Message\DataPolicy;

use App\Messenger\Message\DataPolicy\DataPolicyMessageInterface;
use App\Messenger\Message\DataPolicy\RemovalConfirmationMessage;
use App\Messenger\Message\DataPolicy\RemovalRequestMessage;
use PHPUnit\Framework\TestCase;

final class RemovalConfirmationMessageTest extends TestCase
{
    public function testConstructorSetsProperties(): void
    {
        $errors = [['message' => 'err', 'type' => 'RuntimeException']];

        $message = new RemovalConfirmationMessage(
            uniqueId: 'uid-1',
            storageType: 'elasticsearch',
            status: 'failed',
            errors: $errors,
            tenantId: 'tenant-1',
            ownerApp: 'scoring',
            dataSubjectRawId: 'user-42',
            policyId: 'policy-1',
            policyVersion: '2',
        );

        self::assertSame('uid-1', $message->uniqueId);
        self::assertSame('elasticsearch', $message->storageType);
        self::assertSame('failed', $message->status);
        self::assertSame($errors, $message->errors);
        self::assertSame('tenant-1', $message->tenantId);
        self::assertSame('scoring', $message->ownerApp);
        self::assertSame('user-42', $message->dataSubjectRawId);
        self::assertSame('policy-1', $message->policyId);
        self::assertSame('2', $message->policyVersion);
    }

    public function testIsOwnerReturnsTrueForScoringApp(): void
    {
        $message = $this->createConfirmation(ownerApp: 'scoring');

        self::assertTrue($message->isOwner());
    }

    public function testIsOwnerReturnsFalseForOtherApp(): void
    {
        $message = $this->createConfirmation(ownerApp: 'other-app');

        self::assertFalse($message->isOwner());
    }

    public function testRemovedFactoryCreatesWithRemovedStatus(): void
    {
        $request = $this->createRequest();
        $confirmation = RemovalConfirmationMessage::removed($request);

        self::assertSame(DataPolicyMessageInterface::STATUS_REMOVED, $confirmation->status);
        self::assertSame([], $confirmation->errors);
        self::assertSame($request->uniqueId, $confirmation->uniqueId);
        self::assertSame($request->storageType, $confirmation->storageType);
        self::assertSame($request->tenantId, $confirmation->tenantId);
        self::assertSame($request->ownerApp, $confirmation->ownerApp);
        self::assertSame($request->dataSubjectRawId, $confirmation->dataSubjectRawId);
        self::assertSame($request->policyId, $confirmation->policyId);
        self::assertSame($request->policyVersion, $confirmation->policyVersion);
    }

    public function testFailedFactoryCreatesWithFailedStatusAndErrors(): void
    {
        $request = $this->createRequest();
        $errors = [['message' => 'boom', 'type' => 'RuntimeException']];

        $confirmation = RemovalConfirmationMessage::failed($request, $errors);

        self::assertSame(DataPolicyMessageInterface::STATUS_FAILED, $confirmation->status);
        self::assertSame($errors, $confirmation->errors);
        self::assertSame($request->uniqueId, $confirmation->uniqueId);
    }

    public function testRemovedFactoryAcceptsOptionalErrors(): void
    {
        $request = $this->createRequest();
        $errors = [['message' => 'partial', 'type' => 'Warning']];

        $confirmation = RemovalConfirmationMessage::removed($request, $errors);

        self::assertSame(DataPolicyMessageInterface::STATUS_REMOVED, $confirmation->status);
        self::assertSame($errors, $confirmation->errors);
    }

    private function createRequest(): RemovalRequestMessage
    {
        return new RemovalRequestMessage(
            tenantId: 'tenant-1',
            dataSubjectRawId: 'user-42',
            uniqueId: 'uid-1',
            ownerApp: 'scoring',
            storageType: 'elasticsearch',
            metadata: ['deliveryExecutions' => ['de1']],
            policyId: 'policy-1',
            policyVersion: '2',
        );
    }

    private function createConfirmation(string $ownerApp = 'scoring'): RemovalConfirmationMessage
    {
        return new RemovalConfirmationMessage(
            uniqueId: 'uid-1',
            storageType: 'elasticsearch',
            status: 'removed',
            errors: [],
            tenantId: 'tenant-1',
            ownerApp: $ownerApp,
            dataSubjectRawId: 'user-42',
            policyId: 'policy-1',
            policyVersion: '2',
        );
    }
}
