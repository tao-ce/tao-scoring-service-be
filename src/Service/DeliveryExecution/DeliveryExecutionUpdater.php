<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\DeliveryExecution;

use App\Domain\Entity\DeliveryExecution;
use App\Service\Assessment\AssessmentItemsGetter;
use App\Service\Assessment\AssessmentResultDownloader;
use App\Service\ItemProcessor\DeliveryExecutionItemUpdater;
use App\Service\ResponseHandler\ResponseHandlerChecker;

class DeliveryExecutionUpdater
{
    private AssessmentResultDownloader $assessmentResultDownloader;
    private AssessmentItemsGetter $assessmentItemsGetter;
    private DeliveryExecutionItemUpdater $deliveryExecutionItemUpdater;
    private DeliveryExecutionStorer $deliveryExecutionStorer;
    private ResponseHandlerChecker $responseHandlerChecker;
    private DeliveryExecutionStatusUpdater $deliveryExecutionStatusUpdater;

    public function __construct(
        AssessmentResultDownloader $assessmentResultDownloader,
        AssessmentItemsGetter $assessmentItemsGetter,
        DeliveryExecutionItemUpdater $deliveryExecutionItemUpdater,
        DeliveryExecutionStorer $deliveryExecutionStore,
        ResponseHandlerChecker $responseHandlerChecker,
        DeliveryExecutionStatusUpdater $deliveryExecutionStatusUpdater
    ) {
        $this->assessmentResultDownloader = $assessmentResultDownloader;
        $this->assessmentItemsGetter = $assessmentItemsGetter;
        $this->deliveryExecutionItemUpdater = $deliveryExecutionItemUpdater;
        $this->deliveryExecutionStorer = $deliveryExecutionStore;
        $this->responseHandlerChecker = $responseHandlerChecker;
        $this->deliveryExecutionStatusUpdater = $deliveryExecutionStatusUpdater;
    }

    public function update(
        DeliveryExecution $deliveryExecution,
        string $tenantId,
        ?string $clientId,
        ?string $originalIssuer,
        ?array $ags
    ): void {
        $taoDeliveryId = $deliveryExecution->getDelivery()->getTaoIdentifier();

        $assessmentResultPath = $this->assessmentResultDownloader->download(
            $tenantId,
            $taoDeliveryId,
            $deliveryExecution->getTaoIdentifier()
        );

        $deliveryExecution->setAssessmentResultPath($assessmentResultPath);
        $deliveryExecution->setLtiClientId($clientId);
        $deliveryExecution->setLtiPlatformIssuer($originalIssuer);
        $deliveryExecution->setLtiAgsClaim($ags);

        $scorableItems = $this->assessmentItemsGetter->getScorableItems(
            $taoDeliveryId,
            $tenantId,
            $assessmentResultPath,
            $deliveryExecution->getLocale() === $deliveryExecution->getDelivery()->getDefaultLocale()
                ? null
                : $deliveryExecution->getLocale()
        );

        $this->deliveryExecutionItemUpdater->updateItems($tenantId, $deliveryExecution, $scorableItems);
        $this->deliveryExecutionStorer->store($deliveryExecution);

        if ($this->responseHandlerChecker->hasActiveResponseHandler($deliveryExecution->getDelivery(), $tenantId)) {
            $this->deliveryExecutionStatusUpdater->updateStatusToPending($deliveryExecution);
        } else {
            $this->deliveryExecutionStatusUpdater->updateStatusToCompleted($deliveryExecution);
        }
    }
}
