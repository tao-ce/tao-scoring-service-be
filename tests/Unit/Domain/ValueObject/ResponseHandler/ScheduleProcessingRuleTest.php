<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\ValueObject\ResponseHandler;

use App\Domain\ValueObject\ResponseHandler\ScheduleProcessingRule;
use Carbon\Carbon;
use DateTimeInterface;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ScheduleProcessingRuleTest extends TestCase
{
    public function testGetName(): void
    {
        self::assertSame('schedule', ScheduleProcessingRule::getName());
    }

    public function testCreateWithWrongFormat(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Value is incorrectly formatted');

        new ScheduleProcessingRule('ZZZZZ');
    }

    public function testGetValue(): void
    {
        $scheduleProcessingRule = new ScheduleProcessingRule('* * * * *');

        self::assertSame('* * * * *', $scheduleProcessingRule->getValue());
    }

    public function testIsEmptyReturnTrue(): void
    {
        $scheduleProcessingRule = new ScheduleProcessingRule('');

        self::assertTrue($scheduleProcessingRule->isEmpty());
    }

    public function testIsEmptyReturnFalse(): void
    {
        $scheduleProcessingRule = new ScheduleProcessingRule('* * * * *');

        self::assertFalse($scheduleProcessingRule->isEmpty());
    }

    public function testGetDatetimeThrowException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('To obtain the date, the schedule must be defined');

        $scheduleProcessingRule = new ScheduleProcessingRule('');
        $scheduleProcessingRule->getDateTime();
    }

    public function testGetDatetime(): void
    {
        Carbon::setTestNow('2022-01-01 00:00:00');

        $scheduleProcessingRule = new ScheduleProcessingRule('5 * * * *');

        self::assertSame(
            Carbon::now()->addMinutes(5)->format(DateTimeInterface::RFC3339),
            $scheduleProcessingRule->getDateTime()->format(DateTimeInterface::RFC3339)
        );
    }
}
