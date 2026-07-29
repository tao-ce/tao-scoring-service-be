<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\ScorableTest;
use App\Qti\AssessmentTest\AssessmentTestInterface;

class ScorableTestFactory
{
    public function createFromTest(AssessmentTestInterface $assessmentTest): ScorableTest
    {
        return new ScorableTest($assessmentTest->getIdentifier());
    }
}
