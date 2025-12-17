<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Factory;

use qtism\data\QtiComponent;
use qtism\runtime\common\State;
use qtism\runtime\processing\OutcomeProcessingEngine;

class ResultProcessingEngineFactory
{
    public function createEngine(QtiComponent $outcomeProcessing, State $state): OutcomeProcessingEngine
    {
        return new OutcomeProcessingEngine($outcomeProcessing, $state);
    }
}
