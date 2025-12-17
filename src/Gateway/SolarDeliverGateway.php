<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Gateway;

use App\Domain\Entity\Tenant;
use League\Flysystem\FilesystemOperator;
use Psr\Log\LoggerInterface;

class SolarDeliverGateway implements AssessmentResultDownloadGatewayInterface
{
    public function __construct(
        private FilesystemOperator $qtiDeliveryResultXmlsStorage,
        private LoggerInterface $logger,
    ) {
    }

    public function downloadAssessmentResultXml(
        string $tenantId,
        string $deliveryId,
        string $deliveryExecutionId
    ): string {
        $path = $this->getStoragePath($deliveryId, $deliveryExecutionId);

        $this->logger->debug(
            sprintf(
                '[T:%s] Assessment result XML `%s` (%d Bytes) of delivery `%s` was taken from the delivery using the path `%s`',
                $tenantId,
                $deliveryExecutionId,
                $this->qtiDeliveryResultXmlsStorage->fileSize($path),
                $deliveryId,
                $path
            )
        );

        return $path;
    }

    /**
     * @param string $deliveryId
     * @param string $deliveryExecutionId
     * @return string
     */
    public function getStoragePath(string $deliveryId, string $deliveryExecutionId): string
    {
        return sprintf('%s.xml', $deliveryExecutionId);
    }
}
