<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Message\Event\SolarDeliveryExecutionSubmittedEvent;
use Symfony\Component\Messenger\Envelope;

class DeliveryExecutionSubmittedEventFactory
{
    private MessageFactory $messageFactory;

    public function __construct(MessageFactory $messageFactory)
    {
        $this->messageFactory = $messageFactory;
    }

    public function createFrom(DeliveryExecution $deliveryExecution): Envelope
    {
        return $this->messageFactory->create(
            $this->getEventClass(),
            [$deliveryExecution->getTenantId(), $deliveryExecution->getId()]
        );
    }

    private function getEventClass(): string
    {
        return SolarDeliveryExecutionSubmittedEvent::class;
    }
}
