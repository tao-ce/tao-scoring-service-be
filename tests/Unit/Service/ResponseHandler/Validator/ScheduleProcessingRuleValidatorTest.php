<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\ResponseHandler\Validator;

use App\Service\ResponseHandler\Exception\ResponseHandlerValidatorException;
use App\Service\ResponseHandler\Validator\ScheduleProcessingRuleValidator;
use PHPUnit\Framework\TestCase;

final class ScheduleProcessingRuleValidatorTest extends TestCase
{
    private ScheduleProcessingRuleValidator $scheduleProcessingRuleValidator;

    protected function setUp(): void
    {
        $this->scheduleProcessingRuleValidator = new ScheduleProcessingRuleValidator();
    }

    public function testApplyReturnFalse(): void
    {
        self::assertFalse($this->scheduleProcessingRuleValidator->apply([]));
    }

    public function testApplyReturnTrue(): void
    {
        self::assertTrue($this->scheduleProcessingRuleValidator->apply(['schedule' => 'time']));
    }

    public function testValidateThrowException(): void
    {
        $this->expectException(ResponseHandlerValidatorException::class);
        $this->expectExceptionMessage('Response handler schedule is incorrectly formatted');

        $this->scheduleProcessingRuleValidator->validate(['schedule' => 'invalid time']);
    }

    public function testValidate(): void
    {
        self::assertNull(
            $this->scheduleProcessingRuleValidator->validate(['schedule' => '* * * * *'])
        );
    }
}
