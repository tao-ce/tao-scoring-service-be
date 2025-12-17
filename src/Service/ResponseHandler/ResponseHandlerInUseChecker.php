<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ResponseHandler;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\ResponseHandler;
use App\Repository\DeliveryRepository;

class ResponseHandlerInUseChecker
{
    private DeliveryRepository $deliveryRepository;

    public function __construct(DeliveryRepository $deliveryRepository)
    {
        $this->deliveryRepository = $deliveryRepository;
    }

    /** @throws ResponseHandlerInUseException */
    public function ensureResponseHandlerIsNotInUse(ResponseHandler $responseHandler): void
    {
        if ($responseHandler->getDelivery() === null) {
            $this->ensureMatchAllResponseHandlerIsNotInUse($responseHandler->getTenantId());

            return;
        }

        $this->ensureMatchDeliveryResponseHandlerIsNotInUse($responseHandler->getDelivery());
    }

    /** @throws ResponseHandlerInUseException */
    private function ensureMatchAllResponseHandlerIsNotInUse(string $tenantId): void
    {
        $deliveries = $this->deliveryRepository->findAllWithoutIndividualResponseHandlerHavingResponses($tenantId);

        // Default response handler considered as in use if there are at least one delivery falling under "match all"
        // case (without individual response handler) having at least one response received
        if (count($deliveries) > 0) {
            throw ResponseHandlerInUseException::forMatchAllResponseHandler(count($deliveries));
        }
    }

    /** @throws ResponseHandlerInUseException */
    private function ensureMatchDeliveryResponseHandlerIsNotInUse(Delivery $delivery): void
    {
        if ($delivery->getDeliveryExecutions()->count() > 0) {
            throw ResponseHandlerInUseException::forMatchDeliveryResponseHandler($delivery);
        }
    }
}
