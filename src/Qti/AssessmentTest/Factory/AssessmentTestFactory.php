<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Factory;

use App\Qti\AssessmentTest\AssessmentItem;
use App\Qti\AssessmentTest\AssessmentTest;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Helper\OutcomeDeclaration\InterpretationResolver;
use League\Flysystem\FilesystemOperator;
use Psr\Log\LoggerInterface;
use qtism\data\AssessmentTest as QtiAssessmentTest;
use qtism\data\ExtendedAssessmentItemRef;
use qtism\data\storage\xml\XmlCompactDocument;
use qtism\data\storage\xml\XmlStorageException;

final class AssessmentTestFactory implements AssessmentTestFactoryInterface
{
    private const XML_VERSION = '2.1';
    private const ITEM_CLASS_NAME = 'assessmentItemRef';
    private const OUTCOME_DECLARATION_CLASS_NAME = 'outcomeDeclaration';

    public function __construct(
        private ?FilesystemOperator $qtiCompiledPackagesStorage = null,
        private ?LoggerInterface $logger = null
    ) {
    }

    /**
     * @throws XmlStorageException
     */
    public function createFromXmlString(string $compactTestXmlString, ?string $manifestXmlString = null, ?string $deliveryId = null, ?string $locale = null): AssessmentTestInterface
    {
        $assessmentTestDocument = new XmlCompactDocument(self::XML_VERSION);
        $assessmentTestDocument->loadFromString($compactTestXmlString);

        /** @var QtiAssessmentTest $qtiTest */
        $qtiTest = $assessmentTestDocument->getDocumentComponent();

        $interpretationResolver = new InterpretationResolver();
        $interpretationResolver->setAssessmentTest($qtiTest);

        if ($this->qtiCompiledPackagesStorage !== null) {
            $interpretationResolver->setQtiCompiledPackagesStorage($this->qtiCompiledPackagesStorage);
        }

        if ($deliveryId !== null) {
            $interpretationResolver->setDeliveryId($deliveryId);
        }

        if ($locale !== null) {
            $interpretationResolver->setLocale($locale);
        }

        if ($this->logger !== null) {
            $interpretationResolver->setLogger($this->logger);
        }

        if ($manifestXmlString !== null) {
            $interpretationResolver->loadManifestDocument($manifestXmlString);
        }

        return new AssessmentTest(
            $qtiTest,
            $interpretationResolver,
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
