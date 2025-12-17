<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Collection;

use App\Qti\AssessmentResult\AssessmentResponse;

class AssessmentResponseCollection
{
    /** @var AssessmentResponse[] */
    private array $responses = [];

    public function __construct(AssessmentResponse ...$responses)
    {
        foreach ($responses as $response) {
            $this->addResponse($response);
        }
    }

    private function addResponse(AssessmentResponse $response): void
    {
        $this->responses[$response->getIdentifier()] = $response;
    }

    /**
     * @return AssessmentResponse[]
     */
    public function getResponses(): array
    {
        return $this->responses;
    }

    public function toArray(): array
    {
        $responses = [];
        foreach ($this->responses as $response) {
            $responses[$response->getIdentifier()] = $response->getResponse();
        }

        return $responses;
    }
}
