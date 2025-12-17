<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Event\Exception;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class EventHandlingException extends BadRequestHttpException
{
    public static function missingOrEmptyMessagePayloadProperty(string $key): self
    {
        return new self(
            sprintf('Payload key "%s" is missing or empty', $key)
        );
    }
}