<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Loader;

use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Collection\AssessmentTestCollection;
use App\Qti\AssessmentTest\Factory\AssessmentTestFactoryInterface;
use App\Qti\AssessmentTest\Factory\QtiAssessmentItemFactoryInterface;
use App\Qti\AssessmentTest\Search\QtiComponentSearchInterface;
use App\Qti\Model\Component;
use App\Scoring\Component\ComponentIdentifiersGetter;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use Psr\Log\LoggerInterface;
use Throwable;

class AssessmentTestLoader implements AssessmentTestLoaderInterface
{
    private const LOCALE_PATH_NAME = '__locale';
    private const COMPACT_TEST_XML_FILE_NAME = 'compact-test.xml';
    private const IMS_MANIFEST_XML_FILE_NAME = 'imsmanifest.xml';
    private FilesystemOperator $qtiCompiledPackagesStorage;
    private AssessmentTestFactoryInterface $assessmentTestFactory;
    private QtiAssessmentItemFactoryInterface $qtiAssessmentItemFactory;
    private QtiComponentSearchInterface $qtiComponentSearch;
    private ComponentIdentifiersGetter $componentIdentifiersGetter;
    private LoggerInterface $logger;

    public function __construct(
        FilesystemOperator $qtiCompiledPackagesStorage,
        AssessmentTestFactoryInterface $assessmentTestFactory,
        QtiAssessmentItemFactoryInterface $qtiAssessmentItemFactory,
        QtiComponentSearchInterface $qtiComponentSearch,
        ComponentIdentifiersGetter $componentIdentifiersGetter,
        LoggerInterface $logger
    ) {
        $this->qtiCompiledPackagesStorage = $qtiCompiledPackagesStorage;
        $this->assessmentTestFactory = $assessmentTestFactory;
        $this->qtiAssessmentItemFactory = $qtiAssessmentItemFactory;
        $this->qtiComponentSearch = $qtiComponentSearch;
        $this->componentIdentifiersGetter = $componentIdentifiersGetter;
        $this->logger = $logger;
    }

    /**
     * @throws FilesystemException
     */
    public function loadByDeliveryId(string $deliveryId): AssessmentTestInterface
    {
        $assessmentTest = $this->assessmentTestFactory->createFromXmlString(
            $this->loadXmlFile($deliveryId, self::COMPACT_TEST_XML_FILE_NAME),
            $this->loadXmlFile($deliveryId, self::IMS_MANIFEST_XML_FILE_NAME),
            $deliveryId
        );

        $items = $assessmentTest->getItems();
        foreach ($items as $item) {

            $this->addComponentsToItem($deliveryId, $item);
            $assessmentTest->addItem($item);
        }

        return $assessmentTest;
    }

    /**
     * @throws FilesystemException
     */
    public function loadByDeliveryIdAndLocale(string $deliveryId, ?string $locale = null): AssessmentTestInterface
    {
        $assessmentTest = $this->assessmentTestFactory->createFromXmlString(
            $this->loadXmlFile($deliveryId, self::COMPACT_TEST_XML_FILE_NAME, $locale),
            $this->loadXmlFile($deliveryId, self::IMS_MANIFEST_XML_FILE_NAME, $locale),
            $deliveryId,
            $locale
        );

        $items = $assessmentTest->getItems();
        foreach ($items as $item) {

            $this->addComponentsToItem($deliveryId, $item);
            $assessmentTest->addItem($item);
        }

        return $assessmentTest;
    }

    /**
     * @throws FilesystemException
     */
    public function loadByDeliveryIdWitLocalizedTests(string $deliveryId): AssessmentTestCollection
    {
        $defaultAssessmentTest = $this->assessmentTestFactory->createFromXmlString(
            $this->loadXmlFile($deliveryId, self::COMPACT_TEST_XML_FILE_NAME),
            $this->loadXmlFile($deliveryId, self::IMS_MANIFEST_XML_FILE_NAME),
            $deliveryId
        );

        $this->processAssessmentTest($defaultAssessmentTest, $deliveryId);

        $assessmentTestCollection = new AssessmentTestCollection();
        $this->processAssessmentTestTest($defaultAssessmentTest);

        $assessmentTestCollection->addDefaultTest($defaultAssessmentTest);

        if ($this->qtiCompiledPackagesStorage->directoryExists($this->directoryPathLocales($deliveryId))) {
            $locales = $this->qtiCompiledPackagesStorage->listContents($this->directoryPathLocales($deliveryId));

            foreach ($locales->toArray() as $localeAtt) {
                $path = explode('/', $localeAtt->path());
                $locale = end($path);

                $localeAssessmentTest = $this->assessmentTestFactory->createFromXmlString(
                    $this->loadXmlFile($deliveryId, self::COMPACT_TEST_XML_FILE_NAME, $locale),
                    $this->loadXmlFile($deliveryId, self::IMS_MANIFEST_XML_FILE_NAME, $locale),
                    $deliveryId,
                    $locale
                );

                $this->processAssessmentTest($localeAssessmentTest, $deliveryId, $locale);
                $this->processAssessmentTestTest($localeAssessmentTest, $locale);

                $assessmentTestCollection->addTest($localeAssessmentTest, $locale);
            }
        }

        return $assessmentTestCollection;
    }

    private function processAssessmentTest(AssessmentTestInterface $assessmentTest, string $deliveryId, ?string $locale = null): void
    {
        $items = $assessmentTest->getItems();
        foreach ($items as $item) {
            $this->addComponentsToItem($deliveryId, $item);
            $item->setLocale($locale);
            $assessmentTest->addItem($item);
        }
    }

    private function processAssessmentTestTest(AssessmentTestInterface $assessmentTest, ?string $locale = null): void
    {
        if ($assessmentTest->hasOutcomeDeclarations() && $locale) {
            $assessmentTest->setLocale($locale);
        }
    }

    private function directoryPathLocales(string $deliveryId): string
    {
        return sprintf('%s/%s', $deliveryId, self::LOCALE_PATH_NAME);
    }

    /**
     * @throws FilesystemException
     */
    private function loadXmlFile(string $deliveryId, string $xmlFile, ?string $locale = null): ?string
    {
        $filePath = empty($locale)
            ? sprintf('%s/%s', $deliveryId, $xmlFile)
            : sprintf('%s/%s/%s/%s', $deliveryId, self::LOCALE_PATH_NAME, $locale, $xmlFile);

        try {
            return $this->qtiCompiledPackagesStorage->read($filePath);
        } catch (FilesystemException $e) {
            if ($xmlFile === self::LOCALE_PATH_NAME) {
                $this->logger->error($e->getMessage());

                throw $e;
            }

            $this->logger->info($e->getMessage());

            return null;
        }
    }

    private function addComponentsToItem(string $deliveryId, AssessmentItemInterface $item): void
    {
        try {
            $assessmentItem = $this->qtiAssessmentItemFactory->createFromItemFile($item, $deliveryId);
        } catch (Throwable $throwable) {
            $this->logAttemptToAddComponent($throwable);
            return;
        }

        foreach ($this->componentIdentifiersGetter->getComponentIdentifiers() as $componentIdentifier) {
            $componentsFound = $this->qtiComponentSearch->searchByClassName(
                $assessmentItem['data']['body'],
                $componentIdentifier
            );
            $this->addComponentsFound($item, $componentsFound);
        }
    }

    private function addComponentsFound(AssessmentItemInterface $item, array $componentsFound): void
    {
        foreach ($componentsFound as $componentFound) {
            if ($componentFound instanceof Component) {
                $item->addComponent($componentFound);
            }
        }
    }

    private function logAttemptToAddComponent(Throwable $throwable): void
    {
        $this->logger->info(
            sprintf('Attempt to add the component failed: %s', $throwable->getMessage())
        );
    }
}
