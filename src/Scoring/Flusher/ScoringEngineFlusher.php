<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Flusher;

use OAT\Library\GraderMessengerBridge\Message\Command\CreateResponsesCommand;
use App\Scoring\Exception\ScoringEngineRecoverableException;
use App\Scoring\Model\ScorableDeliveryCollection;
use App\Scoring\Model\ScorableDeliveryExecutionCollection;
use OAT\Library\GraderMessengerBridge\Message\Command\CreateDeliveryCommand;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

class ScoringEngineFlusher implements ScoringEngineFlusherInterface
{
    private bool $emptyResponses;

    public function __construct(
        private MessageBusInterface $messageBus,
        private LoggerInterface $logger,
        private string $scoringEngineName,
        bool $emptyResponses = true
    ) {
        $this->emptyResponses = $emptyResponses;
    }

    /**
     * @throws ScoringEngineRecoverableException
     */
    public function flushDelivery(ScorableDeliveryCollection $scorableDeliveryCollection): void
    {
        $delivery = $scorableDeliveryCollection->getDelivery();
        try {
            $this->messageBus->dispatch(
                new CreateDeliveryCommand(
                    $delivery->getTenantId(),
                    $delivery->getTaoIdentifier(),
                    $delivery->getTestTitle(),
                    $delivery->getTestQtiIdentifier(),
                    $delivery->getReceivedAtTimestamp(),
                    $scorableDeliveryCollection->getItems(),
                    $scorableDeliveryCollection->getTests(),
                    $this->scoringEngineName
                )
            );
        } catch (Throwable $throwable) {
            throw ScoringEngineRecoverableException::fromThrowable($throwable);
        }
    }

    /**
     * @throws ScoringEngineRecoverableException
     */
    public function flushResponses(ScorableDeliveryExecutionCollection $scorableDeliveryExecutionCollection): void
    {
        $deliveryExecution = $scorableDeliveryExecutionCollection->getDeliveryExecution();

        try {
            $this->messageBus->dispatch(
                new CreateResponsesCommand(
                    $deliveryExecution->getTenantId(),
                    $deliveryExecution->getDelivery()->getTaoIdentifier(),
                    $deliveryExecution->getTaoIdentifier(),
                    $deliveryExecution->getTaoTestTakerIdentifier(),
                    $this->scoringEngineName,
                    $deliveryExecution->getTaoTestTakerGroupIdentifier(),
                    $this->getResponses($scorableDeliveryExecutionCollection),
                    $this->getTestResponse($scorableDeliveryExecutionCollection),
                    $deliveryExecution->getAttempt(),
                    $deliveryExecution->getLocale(),
                )
            );
        } catch (Throwable $throwable) {
            throw ScoringEngineRecoverableException::fromThrowable($throwable);
        }

        $this->logger->debug(sprintf('Flushing responses for engine: %s', $this->scoringEngineName));
    }

    private function getResponses(ScorableDeliveryExecutionCollection $scorableDeliveryExecutionCollection): array
    {
        $scorableItems = $scorableDeliveryExecutionCollection->getScorableItems();

        if ($scorableItems->isEmpty()) {
            return [];
        }

        $itemResponses = $scorableDeliveryExecutionCollection->getScorableItems()->getMap();

        $qtiIdentifiers = $scorableDeliveryExecutionCollection->getQtiIdentifiers();
        $emptyResponses = $this->emptyResponses;
        array_walk(
            $itemResponses,
            static function (
                ?array &$responses,
                string $itemIdentifier
            ) use (
                $qtiIdentifiers,
                &$itemResponses,
                $emptyResponses
            ): void {

                if (!$emptyResponses) {
                    foreach ($responses as $key => $value) {
                        if ($value == 'text/plain,base64,') {
                            unset($responses[$key]);
                        }
                    }

                    if (!array_filter($responses)) {
                        unset($itemResponses[$itemIdentifier]);
                    }
                }

                if (empty($qtiIdentifiers[$itemIdentifier])) {
                    return;
                }

                if (null === $responses) {
                    return;
                }

                foreach (array_keys($responses) as $key) {
                    if (!in_array($key, $qtiIdentifiers[$itemIdentifier])) {
                        unset($responses[$key]);
                    }
                }
            }
        );

        return $itemResponses;
    }

    private function getTestResponse(ScorableDeliveryExecutionCollection $scorableDeliveryExecutionCollection): array
    {
        $scorableTest = $scorableDeliveryExecutionCollection->getScorableTest();

        if ($scorableTest === null) {
            return [];
        }

        return ['testIdentifier' => $scorableTest->getTestIdentifier()];
    }
}
