<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult;

use App\Qti\AssessmentResult\Collection\AssessmentItemResponseCollection;
use qtism\data\results\AssessmentResult as QtiAssessmentResult;

interface AssessmentResultInterface
{
    public function getResponses(): AssessmentItemResponseCollection;

    public function getResult(): QtiAssessmentResult;

    public function hasItemResponse(string $identifier): bool;
}
