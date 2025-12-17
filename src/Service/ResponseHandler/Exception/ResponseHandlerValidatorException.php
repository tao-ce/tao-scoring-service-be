<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ResponseHandler\Exception;

use RuntimeException;
use Throwable;

class ResponseHandlerValidatorException extends RuntimeException
{
    public static function engineIsNotSupported(string $engineName): self
    {
        return new self(
            sprintf('Response handler engine `%s` is not supported', $engineName)
        );
    }

    public static function scheduleIsIncorrectlyFormatted(Throwable $throwable): self
    {
        return new self(
            sprintf('Response handler schedule is incorrectly formatted'),
            $throwable->getCode(),
            $throwable
        );
    }
}
