<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Event;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\AbstractUnrecoverableMessageException;
use App\Domain\Exception\DeliveryExecutionNotFoundException;
use App\Domain\Message\Command\SendAgsScoresCommand;
use App\Domain\Message\Command\SendAgsStatusUpdateCommand;
use App\Factory\DeliveryExecutionFactory;
use OAT\Library\GraderMessengerBridge\Message\Event\DeliveryExecutionFinishedEvent;
use App\MessageHandler\AbstractMessageHandler;
use App\Repository\DeliveryExecutionRepository;
use App\Repository\DeliveryRepository;
use App\Service\DeliveryExecution\DeliveryExecutionCreator;
use App\Service\DeliveryExecution\DeliveryExecutionUpdater;
use Doctrine\DBAL\Connection;
use DomainException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

class DeliveryExecutionFinishedEventHandler extends AbstractMessageHandler
{
    public function __construct(
        private DeliveryRepository $deliveryRepository,
        private DeliveryExecutionRepository $deliveryExecutionRepository,
        private DeliveryExecutionUpdater $deliveryExecutionUpdater,
        private DeliveryExecutionCreator $deliveryExecutionCreator,
        private DeliveryExecutionFactory $deliveryExecutionFactory,
        private MessageBusInterface $messageBus,
        Connection $connection,
        LoggerInterface $logger
    ) {
        parent::__construct($connection, $logger);
    }

    /**
     * @param DeliveryExecutionFinishedEvent $message
     * @throws UnrecoverableMessageHandlingException
     */
    protected function handleMessage($message): void
    {
        $tenantId = $message->getTenantId();

        $deliveryExecution = $this->getDeliveryExecution($message->getDeliveryExecutionId(), $message->getAttempt(),  $tenantId);
        if ($deliveryExecution) {
            $this->reprocess($deliveryExecution, $message, $tenantId);

            return;
        }

        $this->process($message, $tenantId);
    }

    private function getDeliveryExecution(string $taoIdentifier, int $attempt, string $tenantId): ?DeliveryExecution
    {
        try {
            $deliveryExecution = $this->deliveryExecutionRepository->findByTaoIdentifier(
                $taoIdentifier,
                $attempt,
                $tenantId
            );
        } catch (DeliveryExecutionNotFoundException $exception) {
            return null;
        }

        if (
            $deliveryExecution->isStatusPending() || // @todo: Check completed?
            $deliveryExecution->isStatusSent()
        ) {
            return $deliveryExecution;
        }

        $warningMessage = $this->logAttemptToDuplicateProcessing($tenantId, $taoIdentifier);
        $this->logger->warning($warningMessage);

        throw new UnrecoverableMessageHandlingException($warningMessage);
    }

    private function reprocess(
        DeliveryExecution $deliveryExecution,
        DeliveryExecutionFinishedEvent $message,
        string $tenantId
    ): void {
        $this->logReprocessingDeliveryExecution($tenantId, $message->getDeliveryExecutionId());

        try {
            $this->deliveryExecutionUpdater->update(
                $deliveryExecution,
                $tenantId,
                $message->getClientId(),
                $message->getOriginalIssuer(),
                $message->getAgs()
            );
        } catch (DomainException $exception) {
            throw new UnrecoverableMessageHandlingException(
                $exception->getMessage(),
                $exception->getCode(),
                $exception
            );
        }

        if ($deliveryExecution->getLtiAgsClaim() !== null) {
            $this->messageBus->dispatch(new SendAgsScoresCommand($deliveryExecution->getId()));
        }
    }

    private function process(DeliveryExecutionFinishedEvent $message, string $tenantId): void
    {
        $this->logProcessingDeliveryExecution($tenantId, $message->getDeliveryExecutionId());

        $delivery = $this->getDelivery($message->getDeliveryId(), $tenantId);

        if (!$delivery->hasEligibleEngines()) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Skipping. Delivery `%s` is not eligible for any scoring engines.',
                    $tenantId,
                    $delivery->getTaoIdentifier()
                )
            );

            if($message->getAgs() === null) {
                $this->logger->debug(
                    sprintf(
                        '[T:%s] Skipping AGS status update DeliverExecution `%s` has no AGS claims.',
                        $tenantId,
                        $message->getDeliveryExecutionId()
                    )
                );

                return;
            }

            $deliveryExecution = $this->deliveryExecutionFactory->createDeliveryExecution(
                $message->getDeliveryExecutionId(),
                $message->getTestTakerId(),
                '',
                $delivery,
                null,
                $message->getClientId(),
                $message->getOriginalIssuer(),
                $message->getAgs()
            );

            $this->messageBus->dispatch(new SendAgsStatusUpdateCommand($deliveryExecution));

            return;
        }

        if ($this->hasNewerAttempt($message->getDeliveryExecutionId(), $message->getAttempt(), $tenantId)) {

            $this->logger->debug(
                sprintf(
                    'DeliveryExecution %s has a newer attempt then %s, skipping',
                    $message->getDeliveryExecutionId(),
                    $message->getAttempt(),
                )
            );

            return;
        }

        try {
            $taoTestTakerGroupIds = $message->getTestTakerGroupIds();
            sort($taoTestTakerGroupIds, SORT_STRING);

            $deliveryExecution = $this->deliveryExecutionCreator->create(
                $delivery,
                $tenantId,
                $message->getDeliveryExecutionId(),
                $message->getTestTakerId(),
                $message->getAttempt(),
                $message->getLocale(),
                !empty($taoTestTakerGroupIds) ? current($taoTestTakerGroupIds) : null,
                $message->getClientId(),
                $message->getOriginalIssuer(),
                $message->getAgs(),
            );
        } catch (DomainException $exception) {
            if (!$this->isExceptionUnrecoverable($exception)) {
                throw $exception;
            }

            throw new UnrecoverableMessageHandlingException(
                $exception->getMessage(),
                $exception->getCode(),
                $exception
            );
        }

        if ($deliveryExecution->getLtiAgsClaim() !== null) {
            $this->messageBus->dispatch(new SendAgsScoresCommand($deliveryExecution->getId()));
        }
    }


    private function hasNewerAttempt(string $taoIdentifier, int $attempt, string $tenantId): bool
    {
        $deliveryExecutionAttempt = $this->deliveryExecutionRepository->
        findMaxAttemptByTaoIdentifier($taoIdentifier, $tenantId);

        return $deliveryExecutionAttempt > $attempt;
    }

    /**
     * @throws Throwable
     */
    private function getDelivery(string $taoDeliveryId, string $tenantId): Delivery
    {
        try {
            return $this->deliveryRepository->findByTaoIdentifier(
                $taoDeliveryId,
                $tenantId
            );
        } catch (Throwable $exception) {
            /**
             * @todo
             *   we should clearly provide a reason why particular assessment result is declined
             *   the idea is to create delivery in database even if it does not contain MS items, but
             *   give it corresponding status and then check it here
             */

            $warningMessage = sprintf(
                '[T:%s] Unable to get delivery `%s` from database: %s',
                $tenantId,
                $taoDeliveryId,
                $exception->getMessage()
            );

            $this->logger->warning($warningMessage);

            throw $exception;
        }
    }

    private function logProcessingDeliveryExecution(string $tenantId, string $taoIdentifier): void
    {
        $this->logger->debug(
            sprintf(
                '[T:%s] Processing of Delivery Execution `%s`',
                $tenantId,
                $taoIdentifier
            )
        );
    }

    private function logReprocessingDeliveryExecution(string $tenantId, string $taoIdentifier): void
    {
        $this->logger->debug(
            sprintf(
                '[T:%s] Reprocessing of Delivery Execution `%s`',
                $tenantId,
                $taoIdentifier
            )
        );
    }

    private function logAttemptToDuplicateProcessing(string $tenantId, string $taoIdentifier): string
    {
        return sprintf(
            '[T:%s] Attempt of duplicate processing of Delivery Execution `%s`',
            $tenantId,
            $taoIdentifier
        );
    }

    private function isExceptionUnrecoverable(DomainException $exception): bool
    {
        if ($exception instanceof AbstractUnrecoverableMessageException) {
            return $exception->isUnrecoverable();
        }

        return true;
    }
}
