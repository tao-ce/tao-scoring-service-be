<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class ScoringEngineValidatorException extends DomainException
{
    public static function itemDoesNoExist(string $itemId, string $deliveryExecutionId): self
    {
        return new self(
            sprintf('Item `%s` does not exist for delivery execution `%s`', $itemId, $deliveryExecutionId)
        );
    }

    public static function itemHasNoScheduleStatus(string $itemId): self
    {
        return new self(
            sprintf('Item `%s` has no schedule status', $itemId)
        );
    }

    public static function itemHasScheduleDateLessThan(string $itemId): self
    {
        return new self(
            sprintf('Item `%s` has schedule date less than current date', $itemId)
        );
    }
}
