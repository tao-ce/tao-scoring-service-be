<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Xml;

class AssessmentResultXmlSanitizer
{
    // Temporary solution, set of entities to replace
    private $entitiesToReplace = [
        '&nbsp;' => ' ',
        '&cent;' => '¢',
        '&pound;' => '£',
        '&yen;' => '¥',
        '&euro;' => '€',
        '&copy;' => '©',
        '&reg;' => '®',
    ];

    public function sanitize(string $xml): string
    {
        return str_replace(
            array_keys($this->entitiesToReplace),
            array_values($this->entitiesToReplace),
            $xml
        );
    }
}
