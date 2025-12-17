<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Gateway\Exception;

use Exception;
use Throwable;

class ScoringEngineGatewayException extends Exception
{
    /** @var bool */
    private $isRecoverable;

    public function __construct(bool $isRecoverable, $message = '', $code = 0, Throwable $previous = null)
    {
        $this->isRecoverable = $isRecoverable;
        parent::__construct($message, $code, $previous);
    }

    public static function unrecoverable(array $payload, string $host, Throwable $exception): self
    {
        return new self(
            false,
            sprintf(
                'Failed to send a request with body %s to %s: %s',
                http_build_query($payload),
                $host,
                $exception->getMessage()
            ),
            $exception->getCode(),
            $exception
        );
    }

    public static function recoverable(array $payload, string $host, Throwable $exception): self
    {
        return new self(
            true,
            sprintf(
                'Unsuccessful attempt to send a request with body %s to %s: %s',
                http_build_query($payload),
                $host,
                $exception->getMessage()
            ),
            $exception->getCode(),
            $exception
        );
    }

    public function isRecoverable(): bool
    {
        return $this->isRecoverable;
    }
}
