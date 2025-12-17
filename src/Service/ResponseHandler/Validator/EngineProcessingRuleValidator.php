<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ResponseHandler\Validator;

use App\Scoring\Registry\ScoringEngineRegistry;
use App\Service\ResponseHandler\Exception\ResponseHandlerValidatorException;

final class EngineProcessingRuleValidator implements ProcessingRuleValidatorInterface
{
    private const RULE_PROPERTY_ENGINE_NAME = 'engine';

    private ScoringEngineRegistry $scoringEngineRegistry;

    public function __construct(ScoringEngineRegistry $scoringEngineRegistry)
    {
        $this->scoringEngineRegistry = $scoringEngineRegistry;
    }

    public function apply(array $processingRule): bool
    {
        return isset($processingRule[self::RULE_PROPERTY_ENGINE_NAME]);
    }

    public function validate(array $processingRule): void
    {
        $engineName = $processingRule[self::RULE_PROPERTY_ENGINE_NAME] ?? null;

        if (null === $engineName || !$this->scoringEngineRegistry->hasScoringEngineForName($engineName)) {
            throw ResponseHandlerValidatorException::engineIsNotSupported($engineName);
        }
    }
}
