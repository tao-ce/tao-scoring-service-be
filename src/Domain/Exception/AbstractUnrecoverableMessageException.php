<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;
use Throwable;

abstract class AbstractUnrecoverableMessageException extends DomainException
{
    private bool $isUnrecoverable;

    public function __construct(string $message, int $code, Throwable $previous = null, bool $isUnrecoverable = true)
    {
        $this->isUnrecoverable = $isUnrecoverable;

        parent::__construct($message, $code, $previous);
    }

    public function isUnrecoverable(): bool
    {
        return $this->isUnrecoverable;
    }
}
