<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Package\Processor;

use App\Domain\Exception\DeliveryNotFoundException;
use App\Qti\AssessmentTest\Collection\AssessmentTestCollection;
use App\Qti\AssessmentTest\Loader\AssessmentTestLoaderInterface;
use App\Qti\AssessmentTest\Package\Processor\Exception\DeliveryPackageProcessingException;
use App\Repository\DeliveryRepository;
use Psr\Log\LoggerInterface;
use Throwable;

class DeliveryPackageProcessor
{
    public function __construct(
        private DeliveryRepository $deliveryRepository,
        private AssessmentTestLoaderInterface $testLoader,
        private LoggerInterface $logger
    ) { }

    public function process(string $solarDeliveryId, string $tenantId): AssessmentTestCollection
    {
        $this->ensureDeliveryWasNotProcessedBefore($solarDeliveryId, $tenantId);

        return $this->loadTestWithLocalizedVersions($solarDeliveryId, $tenantId);
    }

    /**
     * @throws DeliveryPackageProcessingException
     */
    private function ensureDeliveryWasNotProcessedBefore(string $taoDeliveryId, string $tenantId): void
    {
        try {
            $this->deliveryRepository->findByTaoIdentifier($taoDeliveryId, $tenantId);
        } catch (DeliveryNotFoundException $exception) {
            $this->logger->debug(
                sprintf('[T:%s] Delivery `%s` is being processed at first time', $tenantId, $taoDeliveryId)
            );

            return;
        }

        $this->logger->warning(
            sprintf('[T:%s] Attempt of duplicate processing delivery `%s`', $tenantId, $taoDeliveryId)
        );

        throw DeliveryPackageProcessingException::fromAttemptToProcessDuplicateDelivery();
    }

    /**
     * @throws DeliveryPackageProcessingException
     */
    private function loadTestWithLocalizedVersions(string $taoDeliveryId, string $tenantId): AssessmentTestCollection
    {
        try {
            $assessmentTestCollection = $this->testLoader->loadByDeliveryIdWitLocalizedTests($taoDeliveryId);
        } catch (Throwable $exception) {
            $this->logger->error(
                sprintf(
                    '[T:%s] Unable to load QTI test of delivery `%s`: %s',
                    $tenantId,
                    $taoDeliveryId,
                    $exception->getMessage()
                )
            );

            throw DeliveryPackageProcessingException::fromQTITestLoadingFailure();
        }

        return $assessmentTestCollection;
    }
}
