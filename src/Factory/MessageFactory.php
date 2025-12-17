<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use OAT\Library\CorrelationIdsMessenger\Stamp\CorrelationIdsStamp;
use Symfony\Component\Messenger\Envelope;

class MessageFactory
{
    public function create(
        string $class,
        array $constructorArgs,
        string $parentCorrelationId = null,
        string $rootCorrelationId = null
    ): Envelope {
        return $this->wrap(
            new $class(...$constructorArgs),
            $parentCorrelationId,
            $rootCorrelationId
        );
    }

    /** @var object $message */
    private function wrap(
        $message,
        string $parentCorrelationId = null,
        string $rootCorrelationId = null
    ): Envelope {
        return (new Envelope($message))
            ->with(new CorrelationIdsStamp($parentCorrelationId, $rootCorrelationId));
    }
}
