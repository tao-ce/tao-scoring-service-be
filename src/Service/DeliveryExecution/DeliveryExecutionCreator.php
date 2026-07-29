<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\DeliveryExecution;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Factory\DeliveryExecutionFactory;
use App\Qti\AssessmentTest\Loader\AssessmentTestLoaderInterface;
use App\Service\Assessment\AssessmentItemsGetter;
use App\Service\Assessment\AssessmentResultDownloader;
use App\Service\ItemProcessor\DeliveryExecutionItemProcessor;
use App\Service\ResponseHandler\ResponseHandlerChecker;
use Throwable;

class DeliveryExecutionCreator
{
    public function __construct(
        private AssessmentResultDownloader $assessmentResultDownloader,
        private AssessmentItemsGetter $assessmentItemsGetter,
        private AssessmentTestLoaderInterface $assessmentTestLoader,
        private DeliveryExecutionFactory $deliveryExecutionFactory,
        private DeliveryExecutionItemProcessor $deliveryExecutionItemProcessor,
        private DeliveryExecutionStorer $deliveryExecutionStorer,
        private ResponseHandlerChecker $responseHandlerChecker,
        private DeliveryExecutionStatusUpdater $deliveryExecutionStatusUpdater,
        private DeliveryExecutionTransaction $deliveryExecutionTransaction,
        private DeliveryExecutionManager $deliveryExecutionManager,
    ) {
    }

    public function create(
        Delivery $delivery,
        string $tenantId,
        string $taoIdentifier,
        string $taoTestTakerIdentifier,
        int $attempt,
        ?string $locale,
        ?string $taoTestTakerGroupIdentifier,
        ?string $clientId,
        ?string $originalIssuer,
        ?array $ags
    ): DeliveryExecution {
        $assessmentResultPath = $this->assessmentResultDownloader->download(
            $tenantId,
            $delivery->getTaoIdentifier(),
            $taoIdentifier
        );

        $deliveryExecution = $this->deliveryExecutionFactory->createDeliveryExecution(
            $taoIdentifier,
            $taoTestTakerIdentifier,
            $assessmentResultPath,
            $delivery,
            $taoTestTakerGroupIdentifier,
            $clientId,
            $originalIssuer,
            $ags,
            $attempt,
            null,
            $locale ?? $delivery->getDefaultLocale(),
            $delivery->isItemLevelScorable(),
            $delivery->isTestLevelScorable(),
        );

        if ($delivery->isTestLevelScorable()) {

            $assessmentTest = $this->assessmentTestLoader->loadByDeliveryIdAndLocale($delivery->getTaoIdentifier(), $locale);

            if($assessmentTest->hasOutcomeDeclarations()) {
                $this->deliveryExecutionItemProcessor->processTest(
                    $tenantId,
                    $deliveryExecution,
                    $assessmentTest
                );
            }

        } else {
            $scorableItems = $this->assessmentItemsGetter->getScorableItems(
                $delivery->getTaoIdentifier(),
                $tenantId,
                $assessmentResultPath,
                $locale === $delivery->getDefaultLocale() ? null : $locale
            );

            $this->deliveryExecutionItemProcessor->processItems(
                $tenantId,
                $deliveryExecution,
                $scorableItems
            );
        }

        $this->deliveryExecutionTransaction->beginTransaction();

        try {

            $this->deliveryExecutionManager->deactivateCurrent($deliveryExecution);
            $this->deliveryExecutionStorer->store($deliveryExecution);

            if (!$this->responseHandlerChecker->hasActiveResponseHandler($deliveryExecution->getDelivery(), $tenantId)) {
                $this->deliveryExecutionStatusUpdater->updateStatusToCompleted($deliveryExecution);
            }
        }
        catch(Throwable $e) {
            $this->deliveryExecutionTransaction->rollbackTransaction();

            throw $e;
        }

        $this->deliveryExecutionTransaction->commitTransaction();

        return $deliveryExecution;
    }
}
