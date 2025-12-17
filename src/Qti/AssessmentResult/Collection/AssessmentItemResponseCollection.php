<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Collection;

use App\Qti\AssessmentResult\AssessmentItemResponse;

class AssessmentItemResponseCollection
{
    /** @var AssessmentItemResponse[] */
    private array $itemResponses = [];

    public function __construct(AssessmentItemResponse ...$itemResponses)
    {
        foreach ($itemResponses as $itemResponse) {
            $this->addItemResponse($itemResponse);
        }
    }

    private function addItemResponse(AssessmentItemResponse $itemResponse): void
    {
        $this->itemResponses[$itemResponse->getIdentifier()] = $itemResponse;
    }

    public function getByIdentifier(string $identifier): ?AssessmentItemResponse
    {
        return $this->itemResponses[$identifier] ?? null;
    }

    public function hasItemResponse(string $identifier): bool
    {
        return $this->getByIdentifier($identifier) instanceof AssessmentItemResponse;
    }

    /**
     * @return AssessmentItemResponse[]
     */
    public function getItemResponses(): array
    {
        return $this->itemResponses;
    }
}
