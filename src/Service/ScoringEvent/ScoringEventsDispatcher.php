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

class ScoringEventsDispatcher
{
    private array $messages = [];

    public function __construct(
        private readonly ScoringEventsFactory $scoringEventsFactory,
        private readonly MessageBusInterface $messageBus,
        private readonly LoggerInterface $logger,
    )
    { }

    public function dispatchScoresSubmitted(DeliveryExecution $deliveryExecution, string $scorerId, string $taskType): void
    {
        $message = $this->scoringEventsFactory->createScoresSubmittedScoringEvent(
            $deliveryExecution,
            $scorerId,
            TaskType::fromString($taskType)
        );

        $dispatchLog =sprintf(
            '[T:%s]Scoring event `%s` dispatched for DeliveryExecution `%s` and scorer `%s`',
            $deliveryExecution->getTenantId(),
            $message->getScoringEventName(),
            $deliveryExecution->getTaoIdentifier(),
            $scorerId
        );

        $this->messages[] = [
            'message' => $message,
            'log' => $dispatchLog,
        ];

        $this->logger->debug(
            sprintf(
                '[T:%s]Scoring event `%s` prepared to be dispatched for DeliveryExecution `%s` and scorer `%s`',
                $deliveryExecution->getTenantId(),
                $message->getScoringEventName(),
                $deliveryExecution->getTaoIdentifier(),
                $scorerId
            )
        );
    }

    public function dispatchScoringStrategySuccessful(DeliveryExecution $deliveryExecution): void
    {
        $message = $this->scoringEventsFactory->createScoringStrategySuccessfulScoringEvent(
            $deliveryExecution,
        );

        $dispatchLog = sprintf(
            '[T:%s]Scoring event `%s` dispatched for DeliveryExecution `%s`',
            $deliveryExecution->getTenantId(),
            $message->getScoringEventName(),
            $deliveryExecution->getTaoIdentifier(),
        );

        $this->messages[] = [
            'message' => $message,
            'log' => $dispatchLog,
        ];

        $this->logger->debug(
            sprintf(
                '[T:%s]Scoring event `%s` prepared to be  dispatched for DeliveryExecution `%s`',
                $deliveryExecution->getTenantId(),
                $message->getScoringEventName(),
                $deliveryExecution->getTaoIdentifier(),
            )
        );

    }

    public function dispatchScoringStrategyFailed(DeliveryExecution $deliveryExecution, string $failureMessage): void
    {
        $message = $this->scoringEventsFactory->createScoringStrategyFailedScoringEvent(
            $deliveryExecution,
            $failureMessage
        );

        $dispatchLog = sprintf(
            '[T:%s]Scoring event `%s` dispatched for DeliveryExecution `%s`',
            $deliveryExecution->getTenantId(),
            $message->getScoringEventName(),
            $deliveryExecution->getTaoIdentifier(),
        );

        $this->messages[] = [
            'message' => $message,
            'log' => $dispatchLog,
        ];


        $this->logger->debug(
            sprintf(
                '[T:%s]Scoring event `%s` prepared to be dispatched for DeliveryExecution `%s`',
                $deliveryExecution->getTenantId(),
                $message->getScoringEventName(),
                $deliveryExecution->getTaoIdentifier(),
            )
        );
    }

    public function dispatchScorerRequired(DeliveryExecution $deliveryExecution): void
    {
        $message = $this->scoringEventsFactory->createScorerRequiredScoringEvent(
            $deliveryExecution,
        );

        $dispatchLog = sprintf(
            '[T:%s]Scoring event `%s` dispatched for DeliveryExecution `%s`',
            $deliveryExecution->getTenantId(),
            $message->getScoringEventName(),
            $deliveryExecution->getTaoIdentifier(),
        );

        $this->messages[] = [
            'message' => $message,
            'log' => $dispatchLog,
        ];


        $this->logger->debug(
            sprintf(
                '[T:%s]Scoring event `%s` prepared to be dispatched for DeliveryExecution `%s`',
                $deliveryExecution->getTenantId(),
                $message->getScoringEventName(),
                $deliveryExecution->getTaoIdentifier(),
            )
        );
    }

    public function dispatchReviewerRequired(DeliveryExecution $deliveryExecution): void
    {
        $message = $this->scoringEventsFactory->createReviewRequiredScoringEvent(
            $deliveryExecution,
        );

        $dispatchLog = sprintf(
            '[T:%s]Scoring event `%s` prepared to be dispatched for DeliveryExecution `%s`',
            $deliveryExecution->getTenantId(),
            $message->getScoringEventName(),
            $deliveryExecution->getTaoIdentifier(),
        );

        $this->messages[] = [
            'message' => $message,
            'log' => $dispatchLog,
        ];


        $this->logger->debug(
            sprintf(
                '[T:%s]Scoring event `%s` dispatched for DeliveryExecution `%s`',
                $deliveryExecution->getTenantId(),
                $message->getScoringEventName(),
                $deliveryExecution->getTaoIdentifier(),
            )
        );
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
            $this->logger->debug($messageData['log']);

            unset($this->messages[$key]);
        }

        $this->logger->debug('Scoring Events flushed');
    }
}
