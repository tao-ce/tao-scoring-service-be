<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Messenger\Message\DataPolicy;

use App\Messenger\Message\DataPolicy\RemovalRequestMessage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class RemovalRequestMessageTest extends TestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }

    public function testConstructorSetsProperties(): void
    {
        $message = new RemovalRequestMessage(
            tenantId: 'tenant-1',
            dataSubjectRawId: 'user-42',
            uniqueId: 'unique-abc',
            ownerApp: 'scoring',
            storageType: 'elasticsearch',
            metadata: ['deliveryExecutions' => ['de1']],
            policyId: 'policy-1',
            policyVersion: '2',
        );

        self::assertSame('tenant-1', $message->tenantId);
        self::assertSame('user-42', $message->dataSubjectRawId);
        self::assertSame('unique-abc', $message->uniqueId);
        self::assertSame('scoring', $message->ownerApp);
        self::assertSame('elasticsearch', $message->storageType);
        self::assertSame(['deliveryExecutions' => ['de1']], $message->metadata);
        self::assertSame('policy-1', $message->policyId);
        self::assertSame('2', $message->policyVersion);
    }

    public function testIsOwnerReturnsTrueForScoringApp(): void
    {
        $message = $this->createMessage(ownerApp: 'scoring');

        self::assertTrue($message->isOwner());
    }

    public function testIsOwnerReturnsFalseForOtherApp(): void
    {
        $message = $this->createMessage(ownerApp: 'other-app');

        self::assertFalse($message->isOwner());
    }

    public function testDeliveryExecutionsReturnsStringValues(): void
    {
        $message = $this->createMessage(metadata: ['deliveryExecutions' => ['de1', 'de2', 'de3']]);

        self::assertSame(['de1', 'de2', 'de3'], $message->deliveryExecutions());
    }

    public function testDeliveryExecutionsReturnsEmptyArrayWhenKeyMissing(): void
    {
        $message = $this->createMessage(metadata: []);

        self::assertSame([], $message->deliveryExecutions());
    }

    public function testDeliveryExecutionsFiltersNonStringValues(): void
    {
        $message = $this->createMessage(metadata: ['deliveryExecutions' => ['de1', 42, null, 'de2', true]]);

        self::assertSame(['de1', 'de2'], $message->deliveryExecutions());
    }

    public function testFromArrayCreatesValidInstance(): void
    {
        $message = RemovalRequestMessage::fromArray([
            'tenantId' => 'tenant-1',
            'dataSubjectRawId' => 'user-42',
            'uniqueId' => 'unique-abc',
            'ownerApp' => 'scoring',
            'storageType' => 'elasticsearch',
            'metadata' => ['deliveryExecutions' => ['de1']],
            'policyId' => 'policy-1',
            'policyVersion' => '2',
        ]);

        self::assertSame('tenant-1', $message->tenantId);
        self::assertSame('user-42', $message->dataSubjectRawId);
        self::assertSame('unique-abc', $message->uniqueId);
        self::assertSame('scoring', $message->ownerApp);
        self::assertSame('elasticsearch', $message->storageType);
        self::assertSame(['deliveryExecutions' => ['de1']], $message->metadata);
        self::assertSame('policy-1', $message->policyId);
        self::assertSame('2', $message->policyVersion);
    }

    public function testFromArrayDefaultsStorageTypeToElasticsearch(): void
    {
        $message = RemovalRequestMessage::fromArray([
            'tenantId' => 't',
            'dataSubjectRawId' => 'u',
            'uniqueId' => 'id',
            'ownerApp' => 'scoring',
            'policyId' => 'p',
            'policyVersion' => '1',
        ]);

        self::assertSame('elasticsearch', $message->storageType);
    }

    public function testFromArrayDefaultsMetadataToEmptyArray(): void
    {
        $message = RemovalRequestMessage::fromArray([
            'tenantId' => 't',
            'dataSubjectRawId' => 'u',
            'uniqueId' => 'id',
            'ownerApp' => 'scoring',
            'policyId' => 'p',
            'policyVersion' => '1',
        ]);

        self::assertSame([], $message->metadata);
    }

    public function testValidMessageHasNoViolations(): void
    {
        $message = $this->createMessage();

        $violations = $this->validator->validate($message);

        self::assertCount(0, $violations);
    }

    /**
     * @dataProvider blankFieldsProvider
     */
    public function testValidationFailsOnBlankField(string $field, RemovalRequestMessage $message): void
    {
        $violations = $this->validator->validate($message);

        self::assertGreaterThan(0, $violations->count());

        $violatedFields = [];
        foreach ($violations as $violation) {
            $violatedFields[] = $violation->getPropertyPath();
        }

        self::assertContains($field, $violatedFields);
    }

    public function blankFieldsProvider(): array
    {
        $base = fn(array $overrides) => new RemovalRequestMessage(...array_merge([
            'tenantId' => 't',
            'dataSubjectRawId' => 'u',
            'uniqueId' => 'id',
            'ownerApp' => 'scoring',
            'storageType' => 'elasticsearch',
            'metadata' => [],
            'policyId' => 'p',
            'policyVersion' => '1',
        ], $overrides));

        return [
            'blank tenantId' => ['tenantId', $base(['tenantId' => ''])],
            'blank dataSubjectRawId' => ['dataSubjectRawId', $base(['dataSubjectRawId' => ''])],
            'blank uniqueId' => ['uniqueId', $base(['uniqueId' => ''])],
            'blank ownerApp' => ['ownerApp', $base(['ownerApp' => ''])],
            'blank storageType' => ['storageType', $base(['storageType' => ''])],
            'blank policyId' => ['policyId', $base(['policyId' => ''])],
            'blank policyVersion' => ['policyVersion', $base(['policyVersion' => ''])],
        ];
    }

    public function testFromArrayWithMissingFieldsProducesViolations(): void
    {
        $message = RemovalRequestMessage::fromArray([]);

        $violations = $this->validator->validate($message);

        self::assertCount(6, $violations, 'storageType defaults to "elasticsearch", so 6 of 7 string fields should fail');
    }

    private function createMessage(
        string $ownerApp = 'scoring',
        array $metadata = [],
    ): RemovalRequestMessage {
        return new RemovalRequestMessage(
            tenantId: 't',
            dataSubjectRawId: 'u',
            uniqueId: 'id',
            ownerApp: $ownerApp,
            storageType: 'elasticsearch',
            metadata: $metadata,
            policyId: 'p',
            policyVersion: '1',
        );
    }
}
