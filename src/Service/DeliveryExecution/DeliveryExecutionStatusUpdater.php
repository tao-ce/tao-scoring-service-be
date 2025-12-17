<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\DeliveryExecution;

use App\Domain\Entity\DeliveryExecution;
use App\Repository\DeliveryExecutionRepository;
use Doctrine\ORM\ORMException;
use DomainException;
use Psr\Log\LoggerInterface;

class DeliveryExecutionStatusUpdater
{
    private DeliveryExecutionStorer $deliveryExecutionStorer;
    private LoggerInterface $logger;

    public function __construct(DeliveryExecutionStorer $deliveryExecutionStorer, LoggerInterface $logger)
    {
        $this->deliveryExecutionStorer = $deliveryExecutionStorer;
        $this->logger = $logger;
    }

    /**
     * @throws ORMException
     * @throws DomainException
     */
    public function updateStatusToPending(DeliveryExecution $deliveryExecution): void
    {
        $this->updateStatus(DeliveryExecution::STATUS_PENDING, $deliveryExecution);
    }

    /**
     * @throws ORMException
     * @throws DomainException
     */
    public function updateStatusToSending(DeliveryExecution $deliveryExecution): void
    {
        $this->updateStatus(DeliveryExecution::STATUS_SENDING, $deliveryExecution);
    }

    /**
     * @throws ORMException
     * @throws DomainException
     */
    public function updateStatusToSent(DeliveryExecution $deliveryExecution): void
    {
        $this->updateStatus(DeliveryExecution::STATUS_SENT, $deliveryExecution);
    }

    /**
     * @throws ORMException
     * @throws DomainException
     */
    public function updateStatusToCalculation(DeliveryExecution $deliveryExecution): void
    {
        $this->updateStatus(DeliveryExecution::STATUS_CALCULATION, $deliveryExecution);
    }

    /**
     * @throws ORMException
     * @throws DomainException
     */
    public function updateStatusToSubmitted(DeliveryExecution $deliveryExecution): void
    {
        $this->updateStatus(DeliveryExecution::STATUS_SUBMITTED, $deliveryExecution);
    }

    /**
     * @throws ORMException
     * @throws DomainException
     */
    public function updateStatusToCompleted(DeliveryExecution $deliveryExecution): void
    {
        $this->updateStatus(DeliveryExecution::STATUS_COMPLETED, $deliveryExecution);
    }

    /**
     * @throws ORMException
     * @throws DomainException
     */
    public function updateStatusToError(DeliveryExecution $deliveryExecution): void
    {
        $this->updateStatus(DeliveryExecution::STATUS_ERROR, $deliveryExecution);
    }

    /**
     * @throws ORMException
     * @throws DomainException
     */
    private function updateStatus(string $newStatus, DeliveryExecution $deliveryExecution): void
    {
        $previousStatus = $deliveryExecution->getStatus();

        if ($newStatus === $previousStatus) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Status of delivery execution `%s` has not been changed. Statuses are the same.',
                    $deliveryExecution->getTenantId(),
                    $deliveryExecution->getTaoIdentifier()
                ),
                ['status' => $previousStatus]
            );

            return;
        }

        $deliveryExecution->setStatus($newStatus);
        $this->deliveryExecutionStorer->store($deliveryExecution);

        $this->logger->debug(
            sprintf(
                '[T:%s] Status of delivery execution `%s` has been changed from `%s` to `%s`',
                $deliveryExecution->getTenantId(),
                $deliveryExecution->getTaoIdentifier(),
                $previousStatus,
                $newStatus
            )
        );
    }
}
