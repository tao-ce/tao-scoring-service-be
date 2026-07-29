<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Messenger\Serializer;

use App\Messenger\Message\DataPolicy\FullRemovalCheckRequestMessage;
use App\Messenger\Message\DataPolicy\RemovalRequestMessage;
use App\Messenger\Serializer\DataPolicyRequestMessageSerializer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\MessageDecodingFailedException;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class DataPolicyRequestMessageSerializerTest extends TestCase
{
    private ValidatorInterface $validator;
    private DataPolicyRequestMessageSerializer $subject;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();

        $this->subject = new DataPolicyRequestMessageSerializer($this->validator);
    }

    public function testDecodeRemovalRequestByHeaderType(): void
    {
        $envelope = $this->subject->decode([
            'headers' => ['type' => 'data-policy-removal-topic'],
            'body' => json_encode([
                'tenantId' => 'tenant-1',
                'dataSubjectRawId' => 'user-42',
                'uniqueId' => 'uid-1',
                'ownerApp' => 'scoring',
                'storageType' => 'elasticsearch',
                'metadata' => ['deliveryExecutions' => ['de1']],
                'policyId' => 'policy-1',
                'policyVersion' => '2',
            ]),
        ]);

        $message = $envelope->getMessage();

        self::assertInstanceOf(RemovalRequestMessage::class, $message);
        self::assertSame('tenant-1', $message->tenantId);
        self::assertSame('user-42', $message->dataSubjectRawId);
        self::assertSame('uid-1', $message->uniqueId);
    }

    public function testDecodeFullRemovalCheckByHeaderType(): void
    {
        $envelope = $this->subject->decode([
            'headers' => ['type' => 'data-policy-full-removal-check-topic'],
            'body' => json_encode([
                'tenantId' => 'tenant-1',
                'dataSubjectRawId' => 'user-42',
                'ownerApp' => 'scoring',
                'policyId' => 'policy-1',
                'policyVersion' => '2',
                'storageType' => 'elasticsearch',
            ]),
        ]);

        $message = $envelope->getMessage();

        self::assertInstanceOf(FullRemovalCheckRequestMessage::class, $message);
        self::assertSame('tenant-1', $message->tenantId);
        self::assertSame('user-42', $message->dataSubjectRawId);
    }

    public function testDecodeFallsBackToRemovalRequestWhenPayloadHasMetadata(): void
    {
        $envelope = $this->subject->decode([
            'headers' => ['type' => 'unknown-topic'],
            'body' => json_encode([
                'tenantId' => 't',
                'dataSubjectRawId' => 'u',
                'uniqueId' => 'id',
                'ownerApp' => 'scoring',
                'metadata' => ['deliveryExecutions' => ['de1']],
                'policyId' => 'p',
                'policyVersion' => '1',
            ]),
        ]);

        self::assertInstanceOf(RemovalRequestMessage::class, $envelope->getMessage());
    }

    public function testDecodeFallsBackToRemovalRequestWhenPayloadHasUniqueId(): void
    {
        $envelope = $this->subject->decode([
            'headers' => ['type' => 'unknown-topic'],
            'body' => json_encode([
                'tenantId' => 't',
                'dataSubjectRawId' => 'u',
                'uniqueId' => 'id',
                'ownerApp' => 'scoring',
                'policyId' => 'p',
                'policyVersion' => '1',
            ]),
        ]);

        self::assertInstanceOf(RemovalRequestMessage::class, $envelope->getMessage());
    }

    public function testDecodeFallsBackToFullRemovalCheckWhenNoMetadataOrUniqueId(): void
    {
        $envelope = $this->subject->decode([
            'body' => json_encode([
                'tenantId' => 't',
                'dataSubjectRawId' => 'u',
                'ownerApp' => 'scoring',
                'policyId' => 'p',
                'policyVersion' => '1',
                'storageType' => 'elasticsearch',
            ]),
        ]);

        self::assertInstanceOf(FullRemovalCheckRequestMessage::class, $envelope->getMessage());
    }

    public function testDecodeThrowsWhenBodyKeyMissing(): void
    {
        $this->expectException(MessageDecodingFailedException::class);
        $this->expectExceptionMessage('Missing "body" key in encoded envelope.');

        $this->subject->decode([]);
    }

    public function testDecodeThrowsWhenBodyIsNotString(): void
    {
        $this->expectException(MessageDecodingFailedException::class);
        $this->expectExceptionMessage('Invalid "body": expected JSON string.');

        $this->subject->decode(['body' => 123]);
    }

    public function testDecodeThrowsWhenBodyIsInvalidJson(): void
    {
        $this->expectException(MessageDecodingFailedException::class);
        $this->expectExceptionMessage('Invalid JSON in "body"');

        $this->subject->decode(['body' => 'not-json']);
    }

    public function testDecodeThrowsOnValidationFailure(): void
    {
        $this->expectException(MessageDecodingFailedException::class);
        $this->expectExceptionMessage('Failed to decode data policy request message');

        $this->subject->decode([
            'headers' => ['type' => 'data-policy-removal-topic'],
            'body' => json_encode(['tenantId' => '']),
        ]);
    }

    public function testDecodeValidationErrorContainsFieldNames(): void
    {
        try {
            $this->subject->decode([
                'headers' => ['type' => 'data-policy-removal-topic'],
                'body' => json_encode([
                    'tenantId' => 'tenant-1',
                    'ownerApp' => 'scoring',
                    'policyId' => 'p',
                    'policyVersion' => '1',
                ]),
            ]);

            self::fail('Expected MessageDecodingFailedException was not thrown.');
        } catch (MessageDecodingFailedException $e) {
            self::assertStringContainsString('dataSubjectRawId', $e->getMessage());
            self::assertStringContainsString('uniqueId', $e->getMessage());
        }
    }

    public function testEncodeReturnsEmptyArray(): void
    {
        $message = new RemovalRequestMessage('t', 'u', 'id', 'scoring', 'es', [], 'p', '1');
        $envelope = new Envelope($message);

        self::assertSame([], $this->subject->encode($envelope));
    }
}
