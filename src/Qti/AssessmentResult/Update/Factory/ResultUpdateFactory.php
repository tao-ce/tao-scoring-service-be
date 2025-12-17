<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Factory;

use App\Qti\AssessmentResult\Update\DateStamp\UpdateResultDateStampDeterminer;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use qtism\data\results\AssessmentResult;

class ResultUpdateFactory
{
    private const DEFAULT_SOURCED_ID = 'default-sourced-id';

    /** @var UpdateResultDateStampDeterminer */
    private $dateStampDeterminer;

    public function __construct(UpdateResultDateStampDeterminer $dateStampDeterminer)
    {
        $this->dateStampDeterminer = $dateStampDeterminer;
    }

    public function createFromAssessmentResult(AssessmentResult $assessmentResult): AssessmentResultUpdate
    {
        $sourcedId = $this->getContextSourcedId($assessmentResult);
        $updatedAt = $this->dateStampDeterminer->determineValidUpdateResultDatestamp($assessmentResult);

        return new AssessmentResultUpdate($sourcedId, $updatedAt);
    }

    private function getContextSourcedId(AssessmentResult $assessmentResult): string
    {
        $sourcedId = $assessmentResult->getContext()->getSourcedId();

        return $sourcedId ? (string)$sourcedId->getValue() : self::DEFAULT_SOURCED_ID;
    }
}
