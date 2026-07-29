<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ScoringEvent;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\ValueObject\TaskType;
use App\Factory\ScoringEventsFactory;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use OAT\Library\GraderMessengerBridge\Message\Event\ScoringEvent\ScoringEventMessageInterface;

class ScoringEventsDispatcher
{
    private array $messages = [];

    public function __construct(
        private readonly ScoringEventsFactory $scoringEventsFactory,
        private readonly MessageBusInterface $messageBus,
        private readonly LoggerInterface $logger,
    )
    { }

    public function dispatchScoresSubmitted(
        DeliveryExecution $deliveryExecution,
        string $scorerId,
        string $taskType,
        bool $suspicious,
        bool $notEnoughBasisForAssessment,
        bool $isAdministrative
    ): void {
        $message = $this->scoringEventsFactory->createScoresSubmittedScoringEvent(
            $deliveryExecution,
            $scorerId,
            TaskType::fromString($taskType),
            $suspicious,
            $notEnoughBasisForAssessment,
            $isAdministrative
        );

        $this->prepare($message, ['scorerId' => $scorerId]);
    }

    public function dispatchScoringStrategySuccessful(DeliveryExecution $deliveryExecution, bool $isAdministrative = false): void
    {
        $message = $this->scoringEventsFactory->createScoringStrategySuccessfulScoringEvent(
            $deliveryExecution,
            $isAdministrative
        );

        $this->prepare($message);
    }

    public function dispatchScoringStrategyFailed(DeliveryExecution $deliveryExecution, bool $isAdministrative = false, string $eventMessage = ''): void
    {
        $message = $this->scoringEventsFactory->createScoringStrategyFailedScoringEvent(
            $deliveryExecution,
            $isAdministrative,
            $eventMessage
        );

        $this->prepare($message);
    }

    public function dispatchScorerRequired(DeliveryExecution $deliveryExecution, bool $isAdministrative = false): void
    {
        $message = $this->scoringEventsFactory->createScorerRequiredScoringEvent(
            $deliveryExecution,
            $isAdministrative
        );

        $this->prepare($message);
    }

    public function dispatchReviewerRequired(DeliveryExecution $deliveryExecution, bool $isAdministrative = false): void
    {
        $message = $this->scoringEventsFactory->createReviewRequiredScoringEvent(
            $deliveryExecution,
            $isAdministrative
        );

        $this->prepare($message);
    }

    public function dispatchNotEnoughBasisForAssessment(DeliveryExecution $deliveryExecution, bool $isAdministrative = false, string $eventMessage = ''): void
    {
        $message = $this->scoringEventsFactory->createNotEnoughBasisScoringEvent(
            $deliveryExecution,
            $isAdministrative,
            $eventMessage
        );

        $this->prepare($message);
    }

    public function flush() :void
    {
        $this->logger->debug(
            sprintf(
                'Flushing `%s` Scoring Events',
                count($this->messages),
            )
        );

        foreach ($this->messages as $key => $messageData) {
            $this->messageBus->dispatch($messageData['message']);
            $this->logger->debug($messageData['log'], $messageData['context']);

            unset($this->messages[$key]);
        }

        $this->logger->debug('Scoring Events flushed');
    }

    private function prepare(ScoringEventMessageInterface $message, array $context = []): void
    {
        $dispatchLog = sprintf(
            '[T:%s]Scoring event `%s` dispatched for DeliveryExecution `%s`',
            $message->getTenantId(),
            $message->getScoringEventName(),
            $message->getDeliveryExecutionId()
        );

        $this->messages[] = [
            'message' => $message,
            'log' => $dispatchLog,
            'context' => $context,
        ];

        $this->logger->debug(
            sprintf(
                '[T:%s]Scoring event `%s` prepared to be dispatched for DeliveryExecution `%s`',
                $message->getTenantId(),
                $message->getScoringEventName(),
                $message ->getDeliveryExecutionId()
            ),
            $context
        );
    }
}
