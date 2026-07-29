<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Messenger\Message\DataPolicy;

use App\Messenger\Message\DataPolicy\FullRemovalCheckRequestMessage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class FullRemovalCheckRequestMessageTest extends TestCase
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
        $message = new FullRemovalCheckRequestMessage(
            tenantId: 'tenant-1',
            dataSubjectRawId: 'user-42',
            ownerApp: 'scoring',
            policyId: 'policy-1',
            policyVersion: '2',
            storageType: 'postgres',
        );

        self::assertSame('tenant-1', $message->tenantId);
        self::assertSame('user-42', $message->dataSubjectRawId);
        self::assertSame('scoring', $message->ownerApp);
        self::assertSame('policy-1', $message->policyId);
        self::assertSame('2', $message->policyVersion);
        self::assertSame('postgres', $message->storageType);
    }

    public function testDefaultStorageType(): void
    {
        $message = new FullRemovalCheckRequestMessage('t', 'u', 'scoring', 'p', '1');

        self::assertSame('elasticsearch', $message->storageType);
    }

    public function testIsOwnerReturnsTrueForScoringApp(): void
    {
        $message = new FullRemovalCheckRequestMessage('t', 'u', 'scoring', 'p', '1');

        self::assertTrue($message->isOwner());
    }

    public function testIsOwnerReturnsFalseForOtherApp(): void
    {
        $message = new FullRemovalCheckRequestMessage('t', 'u', 'other-app', 'p', '1');

        self::assertFalse($message->isOwner());
    }

    public function testFromArrayCreatesValidInstance(): void
    {
        $message = FullRemovalCheckRequestMessage::fromArray([
            'tenantId' => 'tenant-1',
            'dataSubjectRawId' => 'user-42',
            'ownerApp' => 'scoring',
            'policyId' => 'policy-1',
            'policyVersion' => '2',
            'storageType' => 'elasticsearch',
        ]);

        self::assertSame('tenant-1', $message->tenantId);
        self::assertSame('user-42', $message->dataSubjectRawId);
        self::assertSame('scoring', $message->ownerApp);
        self::assertSame('policy-1', $message->policyId);
        self::assertSame('2', $message->policyVersion);
        self::assertSame('elasticsearch', $message->storageType);
    }

    public function testValidMessageHasNoViolations(): void
    {
        $message = new FullRemovalCheckRequestMessage('t', 'u', 'scoring', 'p', '1');

        $violations = $this->validator->validate($message);

        self::assertCount(0, $violations);
    }

    /**
     * @dataProvider blankFieldsProvider
     */
    public function testValidationFailsOnBlankField(string $field, FullRemovalCheckRequestMessage $message): void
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
        return [
            'blank tenantId' => [
                'tenantId',
                new FullRemovalCheckRequestMessage('', 'u', 'scoring', 'p', '1'),
            ],
            'blank dataSubjectRawId' => [
                'dataSubjectRawId',
                new FullRemovalCheckRequestMessage('t', '', 'scoring', 'p', '1'),
            ],
            'blank ownerApp' => [
                'ownerApp',
                new FullRemovalCheckRequestMessage('t', 'u', '', 'p', '1'),
            ],
            'blank policyId' => [
                'policyId',
                new FullRemovalCheckRequestMessage('t', 'u', 'scoring', '', '1'),
            ],
            'blank policyVersion' => [
                'policyVersion',
                new FullRemovalCheckRequestMessage('t', 'u', 'scoring', 'p', ''),
            ],
            'blank storageType' => [
                'storageType',
                new FullRemovalCheckRequestMessage('t', 'u', 'scoring', 'p', '1', ''),
            ],
        ];
    }

    public function testFromArrayWithMissingFieldsProducesViolations(): void
    {
        $message = FullRemovalCheckRequestMessage::fromArray([]);

        $violations = $this->validator->validate($message);

        self::assertCount(6, $violations);
    }
}
