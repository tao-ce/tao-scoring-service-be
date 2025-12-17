<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Assessment;

use App\Gateway\AssessmentResultDownloadGatewayInterface;
use Psr\Log\LoggerInterface;

class AssessmentResultDownloader
{
    private AssessmentResultDownloadGatewayInterface $assessmentResultDownloadGateway;
    private LoggerInterface $logger;

    public function __construct(
        AssessmentResultDownloadGatewayInterface $assessmentResultDownloadGateway,
        LoggerInterface $logger
    ) {
        $this->assessmentResultDownloadGateway = $assessmentResultDownloadGateway;
        $this->logger = $logger;
    }

    public function download(
        string $tenantId,
        string $deliveryId,
        string $deliveryExecutionId
    ): string {
        $assessmentResultPath = $this->assessmentResultDownloadGateway->downloadAssessmentResultXml(
            $tenantId,
            $deliveryId,
            $deliveryExecutionId
        );

        $this->logger->debug(
            sprintf(
                '[T:%s] Result XML `%s` of delivery `%s` is downloaded and stored by path `%s`',
                $tenantId,
                $deliveryExecutionId,
                $deliveryId,
                $assessmentResultPath
            )
        );

        return $assessmentResultPath;
    }
}
