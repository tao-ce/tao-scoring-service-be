<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Collection;

use App\Collection\StrictCollection;
use App\Domain\Entity\ScorableElementSubmission;

class ScorableElementSubmissionCollection extends StrictCollection
{
    public function __construct(array $elements = [])
    {
        parent::__construct(ScorableElementSubmission::class, $elements);
    }

    public function getScorableElements(): array
    {
        $scorableElements = [];

        /** @var ScorableElementSubmission $submission */
        foreach ($this->getValues() as $submission) {

            $scorableElement = $submission->getScorableElement();

            if (!in_array($scorableElement, $scorableElements)) {
                $scorableElements[] = $scorableElement;
            }
        }

        return $scorableElements;
    }
}
