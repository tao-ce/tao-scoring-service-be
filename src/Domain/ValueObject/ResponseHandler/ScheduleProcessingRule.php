<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\ValueObject\ResponseHandler;

use App\Domain\ValueObject\ProcessingRuleInterface;
use Carbon\Carbon;
use Cron\CronExpression;
use DateTimeInterface;
use InvalidArgumentException;
use Throwable;

class ScheduleProcessingRule implements ProcessingRuleInterface
{
    private ?CronExpression $value = null;

    private const CRON_EXPR_VALUE_NOW = '* * * * *';

    public function __construct(string $value)
    {
        $this->setValue($value);
    }

    private function setValue(string $value): void
    {
        if (empty($value)) {
            return;
        }

        try {
            $this->value = CronExpression::factory($value);
        } catch (Throwable $throwable) {
            throw new InvalidArgumentException(
                'Value is incorrectly formatted',
                $throwable->getCode(),
                $throwable
            );
        }
    }

    public static function getName(): string
    {
        return 'schedule';
    }

    public function isEmpty(): bool
    {
        return null === $this->value;
    }

    public function getValue(): string
    {
        return $this->value ? $this->value->getExpression() : '';
    }

    public function getDateTime(): DateTimeInterface
    {
        if ($this->isEmpty()) {
            throw new InvalidArgumentException('To obtain the date, the schedule must be defined');
        }

        if ($this->cronExpressionIsNow()) {
            return Carbon::now();
        }

        return $this->value->getNextRunDate(
            Carbon::now()->format(DateTimeInterface::RFC3339)
        );
    }

    private function cronExpressionIsNow(): bool
    {
        return self::CRON_EXPR_VALUE_NOW === $this->value->getExpression();
    }
}
