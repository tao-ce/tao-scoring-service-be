<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\ResponseHandler\Validator;

use App\Scoring\Registry\ScoringEngineRegistry;
use App\Service\ResponseHandler\Exception\ResponseHandlerValidatorException;
use App\Service\ResponseHandler\Validator\EngineProcessingRuleValidator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class EngineProcessingRuleValidatorTest extends TestCase
{
    /** @var MockObject|ScoringEngineRegistry */
    private MockObject $scoringEngineRegistryMock;

    private EngineProcessingRuleValidator $engineProcessingRuleValidator;

    protected function setUp(): void
    {
        $this->scoringEngineRegistryMock = $this->createMock(ScoringEngineRegistry::class);
        $this->engineProcessingRuleValidator = new EngineProcessingRuleValidator(
            $this->scoringEngineRegistryMock
        );
    }

    public function testApplyReturnFalse(): void
    {
        self::assertFalse($this->engineProcessingRuleValidator->apply([]));
    }

    public function testApplyReturnTrue(): void
    {
        self::assertTrue($this->engineProcessingRuleValidator->apply(['engine' => 'engine']));
    }

    public function testValidateThrowException(): void
    {
        $this->expectException(ResponseHandlerValidatorException::class);
        $this->expectExceptionMessage('Response handler engine `invalidEngine` is not supported');

        $this->engineProcessingRuleValidator->validate(['engine' => 'invalidEngine']);
    }

    public function testValidate(): void
    {
        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('hasScoringEngineForName')
            ->with('validEngine')
            ->willReturn(true);

        $this->engineProcessingRuleValidator->validate(['engine' => 'validEngine']);
    }
}
