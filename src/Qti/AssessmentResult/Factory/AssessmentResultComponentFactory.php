<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Factory;

use qtism\data\results\AssessmentResult;
use qtism\data\storage\xml\XmlResultDocument;
use qtism\data\storage\xml\XmlStorageException;

class AssessmentResultComponentFactory implements AssessmentResultComponentFactoryInterface
{
    /**
     * @throws XmlStorageException
     */
    public function createFromXmlString(string $xmlString): AssessmentResult
    {
        $assessmentResultDocument = new XmlResultDocument();
        $assessmentResultDocument->loadFromString($xmlString);

        /** @var AssessmentResult $assessmentResult */
        $assessmentResult = $assessmentResultDocument->getDocumentComponent();

        return $assessmentResult;
    }
}
