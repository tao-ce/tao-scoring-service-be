<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Event;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\DeliveryExecutionNotFoundException;
use App\Domain\Message\Event\DeliveryExecutionSubmittedEvent;
use App\MessageHandler\AbstractMessageHandler;
use App\Repository\DeliveryExecutionRepository;
use App\Service\Score\DeliveryExecutionSubmitter;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Throwable;

abstract class DeliveryExecutionSubmittedEventHandler extends AbstractMessageHandler
{
    private DeliveryExecutionRepository $deliveryExecutionRepository;
    private DeliveryExecutionSubmitter $deliveryExecutionSubmitter;

    public function __construct(
        DeliveryExecutionRepository $deliveryExecutionRepository,
        DeliveryExecutionSubmitter $deliveryExecutionSubmitter,
        Connection $connection,
        LoggerInterface $logger
    ) {
        parent::__construct($connection, $logger);

        $this->deliveryExecutionRepository = $deliveryExecutionRepository;
        $this->deliveryExecutionSubmitter = $deliveryExecutionSubmitter;
    }

    protected function submitMessage(DeliveryExecutionSubmittedEvent $message): void
    {
        $tenantId = $message->getTenantId();
        $deliveryExecution = $this->getDeliveryExecution($message->getDeliveryExecutionId(), $tenantId);

        if (!$deliveryExecution->isStatusSending()) {
            $this->logger->warning(
                sprintf(
                    '[T:%s] Attempt of duplicate submitting of Delivery Execution `%s` with id %s',
                    $tenantId,
                    $deliveryExecution->getTaoIdentifier(),
                    $deliveryExecution->getId()
                )
            );

            return;
        }

        if (!$deliveryExecution->isCurrent()) {
            $this->logger->warning(
                sprintf(
                    '[T:%s] Attempt to submit of a non-current Delivery Execution `%s` with id %s',
                    $tenantId,
                    $deliveryExecution->getTaoIdentifier(),
                    $deliveryExecution->getId()
                )
            );

            return;
        }

        try {
            $this->deliveryExecutionSubmitter->submit($deliveryExecution);
        } catch (Throwable $throwable) {
            throw new UnrecoverableMessageHandlingException(
                $throwable->getMessage(),
                $throwable->getCode(),
                $throwable
            );
        }
    }

    /**
     * @throws UnrecoverableMessageHandlingException
     */
    protected function getDeliveryExecution(int $deliveryExecutionId, string $tenantId): DeliveryExecution
    {
        try {
            return $this->deliveryExecutionRepository->findById($deliveryExecutionId, $tenantId);
        } catch (DeliveryExecutionNotFoundException $exception) {
            $errorMessage = $exception->getMessage();
        } catch (Throwable $exception) {
            $errorMessage = sprintf(
                '[T:%s] Error during fetching delivery execution %d from registry',
                $tenantId,
                $deliveryExecutionId
            );
        }

        $this->logger->error($errorMessage);

        throw new UnrecoverableMessageHandlingException(
            $errorMessage,
            $exception->getCode(),
            $exception
        );
    }
}
