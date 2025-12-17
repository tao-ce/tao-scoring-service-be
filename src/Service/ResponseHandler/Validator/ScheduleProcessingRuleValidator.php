<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ResponseHandler\Validator;

use App\Service\ResponseHandler\Exception\ResponseHandlerValidatorException;
use Cron\CronExpression;
use Throwable;

final class ScheduleProcessingRuleValidator implements ProcessingRuleValidatorInterface
{
    private const RULE_PROPERTY_SCHEDULE_NAME = 'schedule';

    public function apply(array $processingRule): bool
    {
        return isset($processingRule[self::RULE_PROPERTY_SCHEDULE_NAME]);
    }

    public function validate(array $processingRule): void
    {
        $schedule = $processingRule[self::RULE_PROPERTY_SCHEDULE_NAME] ?? null;
        if (null === $schedule) {
            return;
        }

        try {
            CronExpression::factory($schedule);
        } catch (Throwable $throwable) {
            throw ResponseHandlerValidatorException::scheduleIsIncorrectlyFormatted($throwable);
        }
    }
}
