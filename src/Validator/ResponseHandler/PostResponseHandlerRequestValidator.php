<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\ResponseHandler;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Type;

class PostResponseHandlerRequestValidator extends AbstractResponseHandlerRequestValidator
{
    private const PARAM_MATCH_DELIVERY_PATTERN = 'deliveryId';
    private const PARAM_PROCESSING_RULES = 'processingRules';

    public function getMatchDeliveryPattern(Request $request): string
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_MATCH_DELIVERY_PATTERN);
    }

    public function getProcessingRules(Request $request): array
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_PROCESSING_RULES);
    }

    protected function getRequestValidationConstraint(): Collection
    {
        return new Collection([
            self::PARAM_MATCH_DELIVERY_PATTERN => [
                new NotBlank(),
                new Type(['string'])
            ],
            self::PARAM_PROCESSING_RULES => $this->getProcessingRulesValidationConstraint()
        ]);
    }
}
