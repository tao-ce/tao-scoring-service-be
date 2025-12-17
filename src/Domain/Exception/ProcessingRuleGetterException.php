<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;
use Throwable;

class ProcessingRuleGetterException extends DomainException
{
    public static function fromPrevious(Throwable $throwable): self
    {
        return new self(
            $throwable->getMessage(),
            $throwable->getCode(),
            $throwable
        );
    }

    public static function unableToGetProcessingRules(): self
    {
        return new self('Unable to get processing rules');
    }

    public static function unableToGetEnginesProcessingRules(): self
    {
        return new self('Unable to get processing rules for engines');
    }
}
