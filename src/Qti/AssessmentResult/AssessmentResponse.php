<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult;

class AssessmentResponse
{
    private string $identifier;
    private string $response;

    public function __construct(string $identifier, string $response)
    {
        $this->identifier = $identifier;
        $this->response = $response;
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    public function getResponse(): string
    {
        return $this->response;
    }
}
