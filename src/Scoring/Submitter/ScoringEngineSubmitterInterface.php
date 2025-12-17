<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Submitter;

use App\Domain\Entity\DeliveryExecution;

interface ScoringEngineSubmitterInterface
{
    public function submitResponsesFrom(
        array $taoIdentifiers,
        ?string $type = null,
        string $status = DeliveryExecution::STATUS_PENDING
    ): void;
}
