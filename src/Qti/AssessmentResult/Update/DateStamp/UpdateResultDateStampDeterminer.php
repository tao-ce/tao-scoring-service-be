<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\DateStamp;

use Carbon\Carbon;
use DateTimeInterface;
use qtism\data\results\AssessmentResult;
use qtism\data\results\ItemResult;

class UpdateResultDateStampDeterminer
{
    public function determineValidUpdateResultDatestamp(AssessmentResult $assessmentResult): DateTimeInterface
    {
        $validDatestamp = Carbon::now();

        $testResult = $assessmentResult->getTestResult();

        if ($testResult) {
            $validDatestamp = $this->updateDatestampIfTargetIsGreater($validDatestamp, $testResult->getDatestamp());
        }

        /** @var ItemResult $itemResult */
        foreach ($assessmentResult->getItemResults() as $itemResult) {
            $validDatestamp = $this->updateDatestampIfTargetIsGreater($validDatestamp, $itemResult->getDatestamp());
        }

        return $validDatestamp->addMinute();
    }

    private function updateDatestampIfTargetIsGreater(Carbon $datestamp, DateTimeInterface $target): Carbon
    {
        if ($datestamp->lessThan($target)) {
            return Carbon::instance($target);
        }

        return $datestamp;
    }
}
