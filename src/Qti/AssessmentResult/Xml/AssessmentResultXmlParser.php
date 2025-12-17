<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Xml;

use App\Qti\AssessmentResult\Factory\AssessmentResultComponentFactoryInterface;
use League\Flysystem\FileNotFoundException;
use League\Flysystem\FilesystemOperator;
use Psr\Log\LoggerInterface;
use qtism\data\results\AssessmentResult;
use qtism\data\storage\xml\XmlStorageException;

class AssessmentResultXmlParser
{
    /** @var FilesystemOperator */
    private $storage;

    /** @var AssessmentResultComponentFactoryInterface */
    private $resultComponentFactory;

    /** @var AssessmentResultXmlSanitizer */
    private $xmlSanitizer;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        FilesystemOperator $qtiDeliveryResultXmlsStorage,
        AssessmentResultComponentFactoryInterface $resultComponentFactory,
        AssessmentResultXmlSanitizer $xmlSanitizer,
        LoggerInterface $logger
    ) {
        $this->storage = $qtiDeliveryResultXmlsStorage;
        $this->logger = $logger;
        $this->xmlSanitizer = $xmlSanitizer;
        $this->resultComponentFactory = $resultComponentFactory;
    }

    /**
     * @throws FileNotFoundException
     * @throws XmlStorageException
     */
    public function parse(string $assessmentResultPath): AssessmentResult
    {
        $this->logger->debug(sprintf('Parsing assessment result XML: %s', $assessmentResultPath));

        $xmlContent = $this->storage->read($assessmentResultPath);
        $sanitizedXml = $this->xmlSanitizer->sanitize($xmlContent);
        $assessmentResult = $this->resultComponentFactory->createFromXmlString($sanitizedXml);

        $this->logger->debug(sprintf('Assessment result parsed successfully: %s', $assessmentResultPath));

        return $assessmentResult;
    }
}
