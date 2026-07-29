<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Messenger\Message\DataPolicy;

use App\Messenger\Message\DataPolicy\FullRemovalCheckRequestMessage;
use App\Messenger\Message\DataPolicy\FullRemovalConfirmationMessage;
use PHPUnit\Framework\TestCase;

final class FullRemovalConfirmationMessageTest extends TestCase
{
    public function testConstructorSetsProperties(): void
    {
        $message = new FullRemovalConfirmationMessage(
            storageType: 'elasticsearch',
            tenantId: 'tenant-1',
            ownerApp: 'scoring',
            dataSubjectRawId: 'user-42',
            policyId: 'policy-1',
            policyVersion: '2',
        );

        self::assertSame('elasticsearch', $message->storageType);
        self::assertSame('tenant-1', $message->tenantId);
        self::assertSame('scoring', $message->ownerApp);
        self::assertSame('user-42', $message->dataSubjectRawId);
        self::assertSame('policy-1', $message->policyId);
        self::assertSame('2', $message->policyVersion);
    }

    public function testIsOwnerReturnsTrueForScoringApp(): void
    {
        $message = new FullRemovalConfirmationMessage('es', 't', 'scoring', 'u', 'p', '1');

        self::assertTrue($message->isOwner());
    }

    public function testIsOwnerReturnsFalseForOtherApp(): void
    {
        $message = new FullRemovalConfirmationMessage('es', 't', 'other-app', 'u', 'p', '1');

        self::assertFalse($message->isOwner());
    }

    public function testFromRequestCopiesAllFieldsFromCheckRequest(): void
    {
        $request = new FullRemovalCheckRequestMessage(
            tenantId: 'tenant-1',
            dataSubjectRawId: 'user-42',
            ownerApp: 'scoring',
            policyId: 'policy-1',
            policyVersion: '2',
            storageType: 'postgres',
        );

        $confirmation = FullRemovalConfirmationMessage::fromRequest($request);

        self::assertSame($request->storageType, $confirmation->storageType);
        self::assertSame($request->tenantId, $confirmation->tenantId);
        self::assertSame($request->ownerApp, $confirmation->ownerApp);
        self::assertSame($request->dataSubjectRawId, $confirmation->dataSubjectRawId);
        self::assertSame($request->policyId, $confirmation->policyId);
        self::assertSame($request->policyVersion, $confirmation->policyVersion);
    }
}
