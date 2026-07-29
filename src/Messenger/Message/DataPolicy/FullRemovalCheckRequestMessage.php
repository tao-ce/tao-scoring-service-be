<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Message\DataPolicy;

use Symfony\Component\Validator\Constraints as Assert;

final class FullRemovalCheckRequestMessage implements DataPolicyMessageInterface
{
    public function __construct(
        #[Assert\NotBlank]
        public string $tenantId,
        #[Assert\NotBlank]
        public string $dataSubjectRawId,
        #[Assert\NotBlank]
        public string $ownerApp,
        #[Assert\NotBlank]
        public string $policyId,
        #[Assert\NotBlank]
        public string $policyVersion,
        #[Assert\NotBlank]
        public string $storageType = 'elasticsearch',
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
            ownerApp: (string) ($data['ownerApp'] ?? ''),
            policyId: (string) ($data['policyId'] ?? ''),
            policyVersion: (string) ($data['policyVersion'] ?? ''),
            storageType: (string) ($data['storageType'] ?? 'elasticsearch'),
        );
    }
}
