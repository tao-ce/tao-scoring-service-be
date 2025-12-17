<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Factory;

use App\Qti\AssessmentTest\AssessmentItem;
use App\Qti\AssessmentTest\AssessmentTest;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use qtism\data\AssessmentTest as QtiAssessmentTest;
use qtism\data\ExtendedAssessmentItemRef;
use qtism\data\storage\xml\XmlCompactDocument;
use qtism\data\storage\xml\XmlStorageException;

final class AssessmentTestFactory implements AssessmentTestFactoryInterface
{
    private const XML_VERSION = '2.1';
    private const ITEM_CLASS_NAME = 'assessmentItemRef';

    /**
     * @throws XmlStorageException
     */
    public function createFromXmlString(string $xmlString): AssessmentTestInterface
    {
        $assessmentTestDocument = new XmlCompactDocument(self::XML_VERSION);
        $assessmentTestDocument->loadFromString($xmlString);

        /** @var QtiAssessmentTest $qtiTest */
        $qtiTest = $assessmentTestDocument->getDocumentComponent();

        return new AssessmentTest(
            $qtiTest,
            $this->createItems($qtiTest)
        );
    }

    private function createItems(QtiAssessmentTest $assessmentTest): array
    {
        $items = [];

        /** @var ExtendedAssessmentItemRef $itemRef */
        foreach ($assessmentTest->getComponentsByClassName(self::ITEM_CLASS_NAME) as $itemRef) {
            $items[] = new AssessmentItem($itemRef);
        }

        return $items;
    }
}
