<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\ResponseHandler;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints\Collection;

class PatchResponseHandlerRequestValidator extends AbstractResponseHandlerRequestValidator
{
    private const PARAM_PROCESSING_RULES = 'processingRules';

    public function getProcessingRules(Request $request): array
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_PROCESSING_RULES);
    }

    protected function getRequestValidationConstraint(): Collection
    {
        return new Collection([
            self::PARAM_PROCESSING_RULES => $this->getProcessingRulesValidationConstraint()
        ]);
    }
}
