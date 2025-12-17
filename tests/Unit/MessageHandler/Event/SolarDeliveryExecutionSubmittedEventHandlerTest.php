<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler\Event;

use App\Domain\Message\Event\DeliveryExecutionSubmittedEvent;
use App\Domain\Message\Event\SolarDeliveryExecutionSubmittedEvent;
use App\MessageHandler\Event\SolarDeliveryExecutionSubmittedEventHandler;
use App\Tests\Unit\MessageHandler\AbstractDeliveryExecutionSubmitterEventHandlerTest;

final class SolarDeliveryExecutionSubmittedEventHandlerTest extends AbstractDeliveryExecutionSubmitterEventHandlerTest
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->deliveryExecutionSubmittedEventHandler = new SolarDeliveryExecutionSubmittedEventHandler(
            $this->deliveryExecutionRepositoryMock,
            $this->deliveryExecutionSubmitterMock,
            $this->connectionMock,
            $this->loggerMock
        );
    }

    protected function createMessage(array $messageArgs): DeliveryExecutionSubmittedEvent
    {
        return new SolarDeliveryExecutionSubmittedEvent(...$messageArgs);
    }
}
