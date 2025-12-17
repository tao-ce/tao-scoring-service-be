<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\ResponseHandler;

use App\Service\ResponseHandler\ResponseHandlerProcessingRulesValidator;
use App\Service\ResponseHandler\Validator\ProcessingRuleValidatorInterface;
use PHPUnit\Framework\TestCase;

final class ResponseHandlerProcessingRulesValidatorTest extends TestCase
{
    private const PROCESSING_RULES = [
        'engine' => 'hbl',
        'schedule' => null,
    ];

    public function testValidate(): void
    {
        $firstProcessingRuleValidatorMock = $this->createMock(ProcessingRuleValidatorInterface::class);
        $firstProcessingRuleValidatorMock
            ->expects(self::once())
            ->method('apply')
            ->with(self::PROCESSING_RULES)
            ->willReturn(true);

        $firstProcessingRuleValidatorMock
            ->expects(self::once())
            ->method('validate')
            ->with(self::PROCESSING_RULES);

        $secondProcessingRuleValidatorMock = $this->createMock(ProcessingRuleValidatorInterface::class);
        $secondProcessingRuleValidatorMock
            ->expects(self::once())
            ->method('apply')
            ->with(self::PROCESSING_RULES)
            ->willReturn(false);

        $secondProcessingRuleValidatorMock
            ->expects(self::never())
            ->method('validate');

        $responseHandlerProcessingRulesValidator = new ResponseHandlerProcessingRulesValidator([
            $firstProcessingRuleValidatorMock,
            $secondProcessingRuleValidatorMock,
        ]);

        $responseHandlerProcessingRulesValidator->validate([self::PROCESSING_RULES]);
    }
}
