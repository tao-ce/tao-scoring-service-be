<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ResponseHandler;

use App\Domain\Entity\Delivery;
use App\Domain\Exception\ResponseHandlerNotFoundException;

class ResponseHandlerChecker
{
    private const RULE_PROPERTY_SCHEDULE_NAME = 'schedule';
    private ResponseHandlerGetter $responseHandlerGetter;

    public function __construct(ResponseHandlerGetter $responseHandlerGetter)
    {
        $this->responseHandlerGetter = $responseHandlerGetter;
    }

    public function hasActiveResponseHandler(Delivery $delivery, string $tenantId): bool
    {
        try {
            $responseHandler = $this->responseHandlerGetter->getByDeliveryAndTenant($delivery, $tenantId);
        } catch (ResponseHandlerNotFoundException $exception) {
            return false;
        }

        if (empty($responseHandler->getProcessingRules()) || !$this->hasActiveSchedule($responseHandler->getProcessingRules())) {
            return false;
        }

        return true;
    }

    private function hasActiveSchedule(array $processingRules): bool
    {
        foreach($processingRules as $processingRule) {
            if (null !== $processingRule[self::RULE_PROPERTY_SCHEDULE_NAME] ?? null) {
                return true;
            }
        }

        return false;
    }
}
