<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult;

use App\Qti\AssessmentResult\Collection\AssessmentResponseCollection;

class AssessmentItemResponse
{
    private string $identifier;
    private AssessmentResponseCollection $responses;

    /**
     * @param AssessmentResponse[] $responses
     */
    public function __construct(string $identifier, array $responses)
    {
        $this->identifier = $identifier;
        $this->responses = new AssessmentResponseCollection(...$responses);
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    public function getResponses(): AssessmentResponseCollection
    {
        return $this->responses;
    }
}
