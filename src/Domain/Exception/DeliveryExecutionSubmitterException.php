<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;
use Throwable;

class DeliveryExecutionSubmitterException extends DomainException
{
    public static function flushingScoringEngine(Throwable $throwable): self
    {
        return new self(
            sprintf(
                'Error during flushing scoring engines: %s',
                $throwable->getMessage()
            ),
            $throwable->getCode(),
            $throwable
        );
    }
}
