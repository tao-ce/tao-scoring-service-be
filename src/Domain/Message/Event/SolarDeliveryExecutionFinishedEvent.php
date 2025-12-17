<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Message\Event;

/**
 * @todo remove this class when TAO and Deliver related changes are ready in MS-2349
 */
final class SolarDeliveryExecutionFinishedEvent extends DeliveryExecutionFinishedEvent
{
    public const EVENT_NAME = 'SolarDeliveryExecutionFinished';
}
