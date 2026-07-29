<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\DeliveryExecution;

use App\Domain\Entity\DeliveryExecution;
use App\Factory\DeliveryExecutionSubmittedEventFactory;
use App\Repository\DeliveryExecutionRepository;
use Carbon\Carbon;
use Symfony\Component\Messenger\MessageBusInterface;

class DeliveryExecutionSchedulesDispatcher
{
    private DeliveryExecutionRepository $deliveryExecutionRepository;
    private DeliveryExecutionSubmittedEventFactory $deliveryExecutionSubmittedEventFactory;
    private DeliveryExecutionStatusUpdater $deliveryExecutionStatusUpdater;
    private MessageBusInterface $messageBus;

    public function __construct(
        DeliveryExecutionRepository $deliveryExecutionRepository,
        DeliveryExecutionSubmittedEventFactory $deliveryExecutionSubmittedEventFactory,
        DeliveryExecutionStatusUpdater $deliveryExecutionStatusUpdater,
        MessageBusInterface $messageBus
    ) {
        $this->deliveryExecutionRepository = $deliveryExecutionRepository;
        $this->deliveryExecutionSubmittedEventFactory = $deliveryExecutionSubmittedEventFactory;
        $this->deliveryExecutionStatusUpdater = $deliveryExecutionStatusUpdater;
        $this->messageBus = $messageBus;
    }

    public function dispatchSchedules(int $limit): int
    {
        $deliveryExecutions = $this->deliveryExecutionRepository->findAllByScorableItemSchedule(
            Carbon::now(),
            $limit
        );

        $deliveryExecutionsForTests = $this->deliveryExecutionRepository->findAllByScorableTestSchedule(
            Carbon::now(),
            $limit
        );

        $allDeliveryExecutions = array_merge($deliveryExecutions, $deliveryExecutionsForTests);

        foreach ($allDeliveryExecutions as $deliveryExecution) {
            $this->dispatchMessage($deliveryExecution);
        }

        return count($allDeliveryExecutions);
    }

    private function dispatchMessage(DeliveryExecution $deliveryExecution): void
    {
        $this->deliveryExecutionStatusUpdater->updateStatusToSending($deliveryExecution);

        $this->messageBus->dispatch(
            $this->deliveryExecutionSubmittedEventFactory->createFrom($deliveryExecution)
        );
    }
}
