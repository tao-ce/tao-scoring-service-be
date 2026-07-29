<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Message\DataPolicy;

use Symfony\Component\Validator\Constraints as Assert;

final class RemovalRequestMessage implements DataPolicyMessageInterface
{
    public function __construct(
        #[Assert\NotBlank]
        public string $tenantId,
        #[Assert\NotBlank]
        public string $dataSubjectRawId,
        #[Assert\NotBlank]
        public string $uniqueId,
        #[Assert\NotBlank]
        public string $ownerApp,
        #[Assert\NotBlank]
        public string $storageType,
        /** @var array{deliveryExecutions?: string[]} */
        public array $metadata,
        #[Assert\NotBlank]
        public string $policyId,
        #[Assert\NotBlank]
        public string $policyVersion,
        public ?string $name = null
    ) {}

    public function isOwner(): bool
    {
        return $this->ownerApp === self::ALLOWED_OWNER_APP;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            tenantId: (string) ($data['tenantId'] ?? ''),
            dataSubjectRawId: (string) ($data['dataSubjectRawId'] ?? ''),
            uniqueId: (string) ($data['uniqueId'] ?? ''),
            ownerApp: (string) ($data['ownerApp'] ?? ''),
            storageType: (string) ($data['storageType'] ?? 'elasticsearch'),
            metadata: is_array($data['metadata'] ?? null) ? $data['metadata'] : [],
            policyId: (string) ($data['policyId'] ?? ''),
            policyVersion: (string) ($data['policyVersion'] ?? ''),
            name: $data['name'] ?? '',
        );
    }

    /** @return string[] */
    public function deliveryExecutions(): array
    {
        $des = $this->metadata['deliveryExecutions'] ?? [];

        return is_array($des)
            ? array_values(array_filter($des, static fn($v) => is_string($v) && trim($v) !== ''))
            : [];
    }
}
