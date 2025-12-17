<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Command;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\DeliveryExecutionIsRecalculatedException;
use App\Domain\Exception\DeliveryExecutionNotFoundException;
use App\Domain\Message\Event\DeliveryExecutionRescoredEvent;
use App\Domain\ValueObject\ScoringStrategy;
use App\Factory\MessageFactory;
use App\MessageHandler\AbstractMessageHandler;
use App\Repository\DeliveryExecutionRepository;
use App\Repository\ScorableItemSubmissionRepository;
use App\Scoring\Factory\Exception\ScorableItemScoreCollectionFactoryException;
use App\Scoring\Factory\ScorableItemScoreCollectionFactory;
use App\Scoring\Model\ScorableItemScoreCollection;
use App\Service\DeliveryExecution\DeliveryExecutionStatusUpdater;
use App\Service\ScorableItemSubmission\ScorableItemSubmissionCreator;
use App\Service\ScoringEvent\ScoringEventsDispatcher;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\ORMException;
use OAT\Library\GraderMessengerBridge\Message\Command\SendScoresCommand;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\RecoverableMessageHandlingException;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

class SendScoresCommandHandler extends AbstractMessageHandler
{
    public function __construct(
        private ScorableItemScoreCollectionFactory $scoreCollectionFactory,
        private DeliveryExecutionRepository $deliveryExecutionRepository,
        private DeliveryExecutionStatusUpdater $deliveryExecutionStatusUpdater,
        private ScorableItemSubmissionRepository $scorableItemSubmissionRepository,
        private ScorableItemSubmissionCreator $scorableItemSubmissionCreator,
        private MessageFactory $messageFactory,
        private ScoringEventsDispatcher $scoringEventsDispatcher,
        private MessageBusInterface $messageBus,
        Connection $connection,
        LoggerInterface $logger
    ) {
        parent::__construct($connection, $logger);
    }

    /**
     * @param SendScoresCommand $message
     */
    protected function handleMessage($message): void
    {
        try {
            $deliveryExecution = $this->getDeliveryExecution(
                $message->getDeliveryExecutionId(),
                $message->getAttempt(),
                $message->getTenantId()
            );

            if (!$deliveryExecution->isCurrent()) {
                $this->logger->info(
                    sprintf(
                        '[T:%s] Delivery execution `%s` is not current, skipping SendScoresCommand handling',
                        $message->getTenantId(),
                        $deliveryExecution->getTaoIdentifier()
                    )
                );

                return;
            }

            if ($deliveryExecution->isStatusCalculating()) {
                throw DeliveryExecutionIsRecalculatedException::fromDeliveryIsBeingRecalculated(
                    $message->getTenantId(),
                    $deliveryExecution->getTaoIdentifier()
                );
            }

            $this->updateDeliveryExecution($deliveryExecution, $message->getScoringStrategy(), $message->getScoringStrategySettings());
            $this->clearUserScores($message->getScorerId(), $deliveryExecution);

            $this->processDeliveryExecutionScores(
                $message->getScorerId(),
                $message->getType(),
                $message->getScores(),
                $deliveryExecution
            );

            //This is only preparing message to be dispatched, search for flush to see when messages are actually sent
            $this->scoringEventsDispatcher->dispatchScoresSubmitted(
                $deliveryExecution,
                $message->getScorerId(),
                $message->getType()
            );

            $this->dispatchDeliveryExecutionRescoredEvent($deliveryExecution->getTenantId(), $deliveryExecution);

        } catch (DeliveryExecutionIsRecalculatedException $exception) {
            throw new RecoverableMessageHandlingException($exception->getMessage());
        } catch (Throwable $exception) {
            throw new UnrecoverableMessageHandlingException($exception->getMessage());
        }

        //We dispatch messages at the very end to prevent them from being resent each time a retry happens
        // due to synchronous nature of the underlying processes
        $this->scoringEventsDispatcher->flush();
    }


    /**
     * @throws ScorableItemScoreCollectionFactoryException
     * @throws NonUniqueResultException
     * @throws ORMException
     */
    private function processDeliveryExecutionScores(
        string $scorerId,
        string $taskType,
        array $scores,
        DeliveryExecution $deliveryExecution
    ): void {

        $scorableItemsCollections = $this->getScorableItemsCollectionsFromScores(
            $scores,
            $deliveryExecution
        );

        /* @var $scorableItemCollection ScorableItemScoreCollection */
        foreach ($scorableItemsCollections as $scorableItemCollection) {
            $this->scorableItemSubmissionCreator->createScorableItemSubmissionFromCollection(
                $scorerId, 
                $taskType,
                $scorableItemCollection
            );
        }
    }


    /**
     * @throws ScorableItemScoreCollectionFactoryException
     */
    private function getScorableItemsCollectionsFromScores(array $scores, DeliveryExecution $deliveryExecution): array
    {
        $scorableItemsScores = [];

        foreach ($scores as $scoreData) {
            $scorableItemsScores[] = $this->scoreCollectionFactory->create(
                $scoreData['itemId'],
                $scoreData['outcomeDeclarations'],
                $deliveryExecution
            );
        }

        return $scorableItemsScores;
    }

    /**
     * @throws NonUniqueResultException
     * @throws DeliveryExecutionNotFoundException
     */
    private function getDeliveryExecution(string $deliveryExecutionId, int $attempt, string $tenant): DeliveryExecution
    {
        return $this->deliveryExecutionRepository->findByTaoIdentifier(
            $deliveryExecutionId,
            $attempt,
            $tenant
        );
    }

    /**
     * @throws ORMException
     */
    private function updateDeliveryExecution(DeliveryExecution $deliveryExecution, ?string $scoringStrategy, ?array $scoringStrategySettings): void
    {
        $deliveryExecution
            ->setScoringStrategy($scoringStrategy ?? ScoringStrategy::getDefaultScoringStrategy()->asString())
            ->setScoringStrategySettings($scoringStrategySettings);

        $this->deliveryExecutionStatusUpdater->updateStatusToCalculation($deliveryExecution);
    }

    private function clearUserScores(string $scorerId, DeliveryExecution $deliveryExecution): void
    {
        $this->scorableItemSubmissionRepository->removeUserScoresForDeliveryExecution($scorerId, $deliveryExecution);
    }

    private function dispatchDeliveryExecutionRescoredEvent(
        string $tenantId,
        DeliveryExecution $deliveryExecution
    ): void {
        $this->messageBus->dispatch(
            $this->messageFactory
                ->create(
                    DeliveryExecutionRescoredEvent::class,
                    [$tenantId, $deliveryExecution->getId()]
                )
        );
    }
}
