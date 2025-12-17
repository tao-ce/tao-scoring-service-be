<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Message\Event;

use App\Domain\Message\Event\DeliveryExecutionFinishedEvent;
use App\Event\Exception\EventHandlingException;
use PHPUnit\Framework\TestCase;

abstract class AbstractDeliveryExecutionFinishedEventTest extends TestCase
{
    private const TENANT_ID = 'tenant-1';

    abstract protected function createSubjectEvent(string $tenantId, array $payload): DeliveryExecutionFinishedEvent;

    public function testItThrowsExceptionOnMissingDeliveryIdKey(): void
    {
        $this->expectException(EventHandlingException::class);
        $this->expectExceptionMessage('Payload key "deliveryId" is missing');

        $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryExecutionId' => 'bar',
                'testTakerId' => 'baz',
                'testTakerGroupId' => 'qux',
            ]
        );
    }

    public function testItThrowsExceptionOnEmptyDeliveryIdKey(): void
    {
        $this->expectException(EventHandlingException::class);
        $this->expectExceptionMessage('Payload key "deliveryId" is missing or empty');

        $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryId' => '',
                'deliveryExecutionId' => 'bar',
                'testTakerId' => 'baz',
                'testTakerGroupId' => 'qux',
            ]
        );
    }

    public function testItThrowsExceptionOnMissingDeliveryExecutionIdKey(): void
    {
        $this->expectException(EventHandlingException::class);
        $this->expectExceptionMessage('Payload key "deliveryExecutionId" is missing or empty');

        $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryId' => 'foo',
                'testTakerId' => 'baz',
                'testTakerGroupId' => 'qux',
            ]
        );
    }

    public function testItThrowsExceptionOnEmptyDeliveryExecutionIdKey(): void
    {
        $this->expectException(EventHandlingException::class);
        $this->expectExceptionMessage('Payload key "deliveryExecutionId" is missing or empty');

        $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryId' => 'foo',
                'deliveryExecutionId' => '',
                'testTakerId' => 'baz',
                'testTakerGroupId' => 'qux',
            ]
        );
    }

    public function testItThrowsExceptionOnMissingTestTakerIdKey(): void
    {
        $this->expectException(EventHandlingException::class);
        $this->expectExceptionMessage('Payload key "testTakerId" is missing or empty');

        $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryId' => 'foo',
                'deliveryExecutionId' => 'baz',
                'testTakerGroupId' => 'qux',
            ]
        );
    }

    public function testItThrowsExceptionOnEmptyTestTakerIdKey(): void
    {
        $this->expectException(EventHandlingException::class);
        $this->expectExceptionMessage('Payload key "testTakerId" is missing or empty');

        $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryId' => 'foo',
                'deliveryExecutionId' => 'bar',
                'testTakerId' => '',
                'testTakerGroupId' => 'qux',
            ]
        );
    }

    public function testItThrowsExceptionOnMissingTestTakerGroupIdKey(): void
    {
        $this->expectException(EventHandlingException::class);
        $this->expectExceptionMessage('Payload key "testTakerGroupIds" should be an array');

        $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryId' => 'foo',
                'deliveryExecutionId' => 'baz',
                'testTakerId' => 'qux',
            ]
        );
    }

    public function testItFailsIfTenantIdIsEmpty(): void
    {
        $this->expectException(EventHandlingException::class);
        $this->expectExceptionMessage('Tenant ID cannot be empty');

        $this->createSubjectEvent(
            '',
            [
                'deliveryId' => 'foo',
                'deliveryExecutionId' => 'bar',
                'testTakerId' => 'baz',
                'testTakerGroupIds' => ['qux'],
            ]
        );
    }

    public function testItCanBeInstantiatedWithValidPayload(): void
    {
        $message = $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryId' => 'foo',
                'deliveryExecutionId' => 'bar',
                'testTakerId' => 'baz',
                'testTakerGroupIds' => ['qux'],
            ]
        );

        $this->assertSame(self::TENANT_ID, $message->getTenantId());
        $this->assertSame('foo', $message->getTaoDeliveryId());
        $this->assertSame('bar', $message->getTaoIdentifier());
        $this->assertSame('baz', $message->getTaoTestTakerIdentifier());
        $this->assertSame('qux', $message->getTaoTestTakerGroupIdentifier());
    }

    public function testItCanBeInstantiatedWithValidPayloadButEmptyTestTakerGroupIds(): void
    {
        $message = $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryId' => 'foo',
                'deliveryExecutionId' => 'bar',
                'testTakerId' => 'baz',
                'testTakerGroupIds' => [],
            ]
        );

        $this->assertSame(self::TENANT_ID, $message->getTenantId());
        $this->assertSame('foo', $message->getTaoDeliveryId());
        $this->assertSame('bar', $message->getTaoIdentifier());
        $this->assertSame('baz', $message->getTaoTestTakerIdentifier());
        $this->assertNull($message->getTaoTestTakerGroupIdentifier());
    }

    public function testItCanBeInstantiatedWithClientId(): void
    {
        $message = $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryId' => 'foo',
                'deliveryExecutionId' => 'bar',
                'testTakerId' => 'baz',
                'testTakerGroupIds' => ['qux'],
                'clientId' => 'clientId',
            ]
        );

        $this->assertSame('clientId', $message->getClientId());
    }

    public function testItCanBeInstantiatedWithoutClientId(): void
    {
        $message = $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryId' => 'foo',
                'deliveryExecutionId' => 'bar',
                'testTakerId' => 'baz',
                'testTakerGroupIds' => ['qux'],
            ]
        );

        $this->assertSame(null, $message->getClientId());
    }

    public function testItCanBeInstantiatedWithOriginalIssuer(): void
    {
        $message = $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryId' => 'foo',
                'deliveryExecutionId' => 'bar',
                'testTakerId' => 'baz',
                'testTakerGroupIds' => ['qux'],
                'originalIssuer' => 'originalIssuer',
            ]
        );

        $this->assertSame('originalIssuer', $message->getOriginalIssuer());
    }

    public function testItCanBeInstantiatedWithoutOriginalIssuer(): void
    {
        $message = $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryId' => 'foo',
                'deliveryExecutionId' => 'bar',
                'testTakerId' => 'baz',
                'testTakerGroupIds' => ['qux'],
            ]
        );

        $this->assertSame(null, $message->getOriginalIssuer());
    }

    public function testItCanBeInstantiatedWithWithAgs(): void
    {
        $message = $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryId' => 'foo',
                'deliveryExecutionId' => 'bar',
                'testTakerId' => 'baz',
                'testTakerGroupIds' => ['qux'],
                'ags' => ['foo' => 'bar'],
            ]
        );

        $this->assertSame(['foo' => 'bar'], $message->getAgs());
    }

    public function testItCanBeInstantiatedWithoutWithAgs(): void
    {
        $message = $this->createSubjectEvent(
            self::TENANT_ID,
            [
                'deliveryId' => 'foo',
                'deliveryExecutionId' => 'bar',
                'testTakerId' => 'baz',
                'testTakerGroupIds' => ['qux'],
            ]
        );

        $this->assertSame([], $message->getAgs());
    }
}
