<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

class ResponseHandler implements EntityInterface
{
    public const MATCH_ALL_PATTERN = '*';

    private ?int $id = null;
    private ?Delivery $delivery = null;
    private array $processingRules;
    private string $tenantId;

    public function __construct(
        ?Delivery $delivery,
        array $processingRules,
        string $tenantId
    ) {
        $this->delivery = $delivery;
        $this->processingRules = $processingRules;
        $this->tenantId = $tenantId;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDelivery(): ?Delivery
    {
        return $this->delivery;
    }

    public function getProcessingRules(): array
    {
        return $this->processingRules;
    }

    public function setProcessingRules(array $processingRules): void
    {
        $this->processingRules = $processingRules;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }
}
