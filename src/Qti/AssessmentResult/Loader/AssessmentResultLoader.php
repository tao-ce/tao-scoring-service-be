<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Loader;

use App\Qti\AssessmentResult\AssessmentResultInterface;
use App\Qti\AssessmentResult\Factory\AssessmentResultFactoryInterface;
use League\Flysystem\FileNotFoundException;
use League\Flysystem\FilesystemOperator;

final class AssessmentResultLoader implements AssessmentResultLoaderInterface
{
    /** @var FilesystemOperator */
    private $qtiDeliveryResultXmlsStorage;

    /** @var AssessmentResultFactoryInterface */
    private $assessmentResultFactory;

    public function __construct(
        FilesystemOperator $qtiDeliveryResultXmlsStorage,
        AssessmentResultFactoryInterface $assessmentResultFactory
    ) {
        $this->qtiDeliveryResultXmlsStorage = $qtiDeliveryResultXmlsStorage;
        $this->assessmentResultFactory = $assessmentResultFactory;
    }

    /**
     * @throws FileNotFoundException
     */
    public function loadFromAssessmentResultPath(string $assessmentResultPath): AssessmentResultInterface
    {
        return $this->assessmentResultFactory->createFromXmlString(
            $this->qtiDeliveryResultXmlsStorage->read($assessmentResultPath)
        );
    }
}
