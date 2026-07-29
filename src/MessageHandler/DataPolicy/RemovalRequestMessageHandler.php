<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\DataPolicy;

use App\Messenger\Message\DataPolicy\RemovalConfirmationMessage;
use App\Messenger\Message\DataPolicy\RemovalRequestMessage;
use App\Service\DataPolicy\DataPolicyTestResultsCleanerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

#[AsMessageHandler]
final class RemovalRequestMessageHandler
{
    public function __construct(
        private DataPolicyTestResultsCleanerInterface $dataPolicyCleaner,
        private MessageBusInterface $messageBus,
    ) {}

    public function __invoke(RemovalRequestMessage $message): void
    {
        if (!$message->isOwner()) {
            // a lot of apps publish to the same topic; just silently skip.
            return;
        }

        $errors = [];

        try {
            $deliveryExecutionIds = $message->deliveryExecutions();

            $this->dataPolicyCleaner->deleteDeliveryExecutions($deliveryExecutionIds);
            $this->dataPolicyCleaner->deleteByUserLogin($message->dataSubjectRawId);



            $this->messageBus->dispatch(RemovalConfirmationMessage::removed($message));
        } catch (Throwable $e) {
            $errors[] = [
                'message' => $e->getMessage(),
                'type' => $e::class,
            ];

            $this->messageBus->dispatch(RemovalConfirmationMessage::failed($message, $errors));
        }
    }
}
