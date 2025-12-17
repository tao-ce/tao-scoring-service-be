<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Assessment;

use App\Domain\Exception\AssessmentResultGetterException;
use App\Qti\AssessmentResult\AssessmentResultInterface;
use App\Qti\AssessmentResult\Loader\AssessmentResultLoaderInterface;
use Psr\Log\LoggerInterface;
use Throwable;

class AssessmentResultGetter
{
    private AssessmentResultLoaderInterface $assessmentResultLoader;
    private LoggerInterface $logger;

    public function __construct(
        AssessmentResultLoaderInterface $assessmentResultLoader,
        LoggerInterface $logger
    ) {
        $this->assessmentResultLoader = $assessmentResultLoader;
        $this->logger = $logger;
    }

    /**
     * @throws AssessmentResultGetterException
     */
    public function getResults(string $tenantId, string $assessmentResultPath): AssessmentResultInterface
    {
        try {
            $assessmentResult = $this->assessmentResultLoader->loadFromAssessmentResultPath($assessmentResultPath);
            $this->logResultsExtracted($tenantId, $assessmentResultPath);
        } catch (Throwable $throwable) {
            $errorMessage = $this->getErrorMessage($tenantId, $assessmentResultPath, $throwable);
            $this->logger->error($errorMessage);

            throw new AssessmentResultGetterException($errorMessage, $throwable->getCode(), $throwable);
        }

        return $assessmentResult;
    }

    private function logResultsExtracted(string $tenantId, string $assessmentResultPath): void
    {
        $this->logger->debug(
            sprintf(
                '[T:%s] Results have been extracted from path `%s`',
                $tenantId,
                $assessmentResultPath
            )
        );
    }

    private function getErrorMessage(string $tenantId, string $assessmentResultPath, Throwable $throwable): string
    {
        return sprintf(
            '[T:%s] Error during loading Assessment Result XML from path `%s`: %s',
            $tenantId,
            $assessmentResultPath,
            $throwable->getMessage()
        );
    }
}
