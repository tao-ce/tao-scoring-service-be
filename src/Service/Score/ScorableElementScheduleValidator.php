<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Score;

use App\Domain\Entity\ScorableElementSchedule;
use App\Domain\Exception\ScoringEngineValidatorException;
use Carbon\Carbon;

class ScorableElementScheduleValidator
{
    public function validate(ScorableElementSchedule $scorableElementSchedule): void
    {
        $schedule = $scorableElementSchedule->getSchedule();

        if (null === $schedule) {
            return;
        }

        if (Carbon::now()->lessThan($schedule)) {
            throw ScoringEngineValidatorException::elementHasScheduleDateLessThan(
                $scorableElementSchedule->getScorableElementIdentifier()
            );
        }
    }
}
