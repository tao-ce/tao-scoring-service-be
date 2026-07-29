<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Command;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\DeliveryExecutionAdministrativeStateException;
use App\Domain\Exception\DeliveryExecutionAppealStateException;
use App\Domain\Exception\DeliveryExecutionIsNotCurrentException;
use App\Domain\Exception\DeliveryExecutionIsRecalculatedException;
use App\Domain\Exception\DeliveryExecutionNotFoundException;
use App\Domain\Message\Event\DeliveryExecutionRescoredEvent;
use App\Domain\ValueObject\ScoringStrategy;
use App\Factory\MessageFactory;
use App\MessageHandler\AbstractMessageHandler;
use App\Repository\DeliveryExecutionRepository;
use App\Repository\ScorableElementSubmissionRepository;
use App\Scoring\Factory\Exception\ScorableItemScoreCollectionFactoryException;
use App\Scoring\Factory\Exception\ScorableTestScoreCollectionFactoryException;
use App\Scoring\Factory\ScorableItemScoreCollectionFactory;
use App\Scoring\Factory\ScorableTestScoreCollectionFactory;
use App\Scoring\Model\ScorableItemScoreCollection;
use App\Scoring\Model\ScorableTestScoreCollection;
use App\Service\DeliveryExecution\DeliveryExecutionStatusUpdater;
use App\Service\Submission\ScorableElementSubmissionCreator;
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
        private readonly ScorableItemScoreCollectionFactory $scorableItemScoreCollectionFactory,
        private readonly ScorableTestScoreCollectionFactory $scorableTestScoreCollectionFactory,
        private readonly DeliveryExecutionRepository $deliveryExecutionRepository,
        private readonly DeliveryExecutionStatusUpdater $deliveryExecutionStatusUpdater,
        private readonly ScorableElementSubmissionRepository $scorableElementSubmissionRepository,
        private readonly ScorableElementSubmissionCreator $scorableElementSubmissionCreator,
        private readonly MessageFactory $messageFactory,
        private readonly ScoringEventsDispatcher $scoringEventsDispatcher,
        private readonly MessageBusInterface $messageBus,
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
            $deliveryExecution = $this->getDeliveryExecutionFromMessage($message);
            $this->dispatchScoresSubmittedEventFromMessage($deliveryExecution, $message);

            $this->validateDeliveryExecution(
                $deliveryExecution,
                $message->isAppeal(),
                $message->isAdministrative(),
                $message->getTenantId()
            );

            $this->updateDeliveryExecutionFromMessage($deliveryExecution, $message);
            $this->clearUserScores($message->getScorerId(), $deliveryExecution, $message->isAppeal());
            $this->processDeliveryExecutionScoresFromMessage($deliveryExecution, $message);

            $this->dispatchDeliveryExecutionRescoredEvent($deliveryExecution->getTenantId(), $deliveryExecution);

        } catch (DeliveryExecutionIsNotCurrentException $exception) {
            $this->logger->info(
                sprintf(
                    '[T:%s] Skipping SendScoresCommand handling: %s',
                    $message->getTenantId(),
                    $exception->getMessage(),
                )
            );

            return;

        } catch (DeliveryExecutionAdministrativeStateException $exception) {

            // No return as we still want Events to be dispatched
            $this->logger->info(
                sprintf(
                    '[T:%s] Skipping SendScoresCommand handling: %s',
                    $message->getTenantId(),
                    $exception->getMessage(),
                )
            );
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
     * @throws ScorableTestScoreCollectionFactoryException
     * @throws NonUniqueResultException
     * @throws ORMException
     */
    private function processDeliveryExecutionScoresFromMessage(
        DeliveryExecution $deliveryExecution,
        SendScoresCommand $message,
    ): void {

        $scorableItemsCollections = $this->getScorableItemsCollectionsFromScores(
            $message->getScores(),
            $deliveryExecution,
            $message->isSuspicious(),
            $message->isNotEnoughBasisForAssessment(),
            $message->isAppeal(),
            $message->getNotEnoughBasisForAssessmentNote(),
            $message->isAdministrative(),
        );

        /* @var $scorableItemCollection ScorableItemScoreCollection */
        foreach ($scorableItemsCollections as $scorableItemCollection) {
            $this->scorableElementSubmissionCreator->createScorableItemSubmissionFromCollection(
                $message->getScorerId(),
                $message->getType(),
                $scorableItemCollection
            );
        }

        $scorableTestCollections = $this->getScorableTestCollectionsFromScores(
            $message->getScores(),
            $deliveryExecution,
            $message->isSuspicious(),
            $message->isNotEnoughBasisForAssessment(),
            $message->isAppeal(),
            $message->getNotEnoughBasisForAssessmentNote(),
            $message->isAdministrative(),
        );

        /* @var $scorableTestCollection ScorableTestScoreCollection */
        foreach ($scorableTestCollections as $scorableTestCollection) {
            $this->scorableElementSubmissionCreator->createScorableTestSubmissionFromCollection(
                $message->getScorerId(),
                $message->getType(),
                $scorableTestCollection
            );
        }
    }

    /**
     * @throws ScorableItemScoreCollectionFactoryException
     */
    private function getScorableItemsCollectionsFromScores(
        array $scores,
        DeliveryExecution $deliveryExecution,
        bool $isSuspicious,
        bool $hasNotEnoughBasisForAssessment,
        bool $isAppeal,
        ?string $notEnoughBasisForAssessmentNote,
        bool $isAdministrative,
    ): array
    {
        $scorableItemsScores = [];

        foreach ($scores as $scoreData) {

            if ($scoreData['isTestLevel']) {
                continue;
            }

            $scorableItemScores = $this->scorableItemScoreCollectionFactory->create(
                $scoreData['elementId'],
                $scoreData['outcomeDeclarations'],
                $deliveryExecution,
                $isSuspicious,
                $hasNotEnoughBasisForAssessment,
                $isAppeal,
                $notEnoughBasisForAssessmentNote,
                $isAdministrative,
            );

            $scorableItemsScores[] = $scorableItemScores;
        }

        return $scorableItemsScores;
    }

    /**
     * @throws ScorableTestScoreCollectionFactoryException
     */
    private function getScorableTestCollectionsFromScores(
        array $scores,
        DeliveryExecution $deliveryExecution,
        bool $isSuspicious,
        bool $hasNotEnoughBasisForAssessment,
        bool $isAppeal,
        ?string $notEnoughBasisForAssessmentNote,
        bool $isAdministrative,
    ): array
    {
        $scorableTestScores = [];

        foreach ($scores as $scoreData) {

            if (!$scoreData['isTestLevel']) {
                continue;
            }

            $scorableTestScores[] = $this->scorableTestScoreCollectionFactory->create(
                $scoreData['elementId'],
                $scoreData['outcomeDeclarations'],
                $deliveryExecution,
                $isSuspicious,
                $hasNotEnoughBasisForAssessment,
                $isAppeal,
                $notEnoughBasisForAssessmentNote,
                $isAdministrative,
            );
        }

        return $scorableTestScores;
    }

    /**
     * @throws NonUniqueResultException
     * @throws DeliveryExecutionNotFoundException
     */
    private function getDeliveryExecutionFromMessage(SendScoresCommand $message): DeliveryExecution
    {
        return $this->deliveryExecutionRepository->findByTaoIdentifier(
            $message->getDeliveryExecutionId(),
            $message->getAttempt(),
            $message->getTenantId()
        );
    }

    /**
     * @throws ORMException
     */
    private function updateDeliveryExecutionFromMessage(
        DeliveryExecution $deliveryExecution,
        SendScoresCommand $message,
    ): void
    {
        $deliveryExecution
            ->setScoringStrategy($message->getScoringStrategy() ?? ScoringStrategy::getDefaultScoringStrategy()->asString())
            ->setScoringStrategySettings($message->getScoringStrategySettings())
            ->setAppeal($message->isAppeal())
            ->setIsAdministrative($message->isAdministrative())
        ;

        $this->deliveryExecutionStatusUpdater->updateStatusToCalculation($deliveryExecution);
    }

    private function clearUserScores(string $scorerId, DeliveryExecution $deliveryExecution, bool $isAppeal = false): void
    {
        $this->scorableElementSubmissionRepository->removeUserScoresForDeliveryExecution($scorerId, $deliveryExecution, $isAppeal);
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

    /**
     * @throws DeliveryExecutionIsNotCurrentException
     * @throws DeliveryExecutionIsRecalculatedException
     * @throws DeliveryExecutionAppealStateException
     * @throws DeliveryExecutionAdministrativeStateException
     */
    private function validateDeliveryExecution(DeliveryExecution $deliveryExecution, bool $isAppeal, bool $isAdministrative, string $tenantId): void
    {
        if (!$deliveryExecution->isCurrent()) {
            throw DeliveryExecutionIsNotCurrentException::fromDeliveryIsNotCurrent(
                $deliveryExecution->getTaoIdentifier()
            );
        }

        if ($deliveryExecution->isStatusCalculating()) {
            throw DeliveryExecutionIsRecalculatedException::fromDeliveryIsBeingRecalculated(
                $tenantId,
                $deliveryExecution->getTaoIdentifier()
            );
        }

        if ($deliveryExecution->isAppeal() && !$isAppeal) {
            throw DeliveryExecutionAppealStateException::fromAppealStateCanNotBeReverted(
                $tenantId,
                $deliveryExecution->getTaoIdentifier()
            );
        }

        // if DelExec isAdministrative is true
        // and message sends isAdministrative false
        // BUT DelExec isAppeal = false and message isAppeal=true
        // we allow the scores to be overwritten
        // because that means scores in appeal stage
        // are going to overwrite admins scores from standard stage
        // we can use === comparison because previous check takes care of invalid isAppeal state already
        if (
            $deliveryExecution->isAdministrative()
            && !$isAdministrative
            && ($isAppeal === $deliveryExecution->isAppeal())
        ) {
            throw DeliveryExecutionAdministrativeStateException::fromAdministrativeStateConflict(
                $tenantId,
                $deliveryExecution->getTaoIdentifier()
            );
        }
    }

    private function dispatchScoresSubmittedEventFromMessage(DeliveryExecution $deliveryExecution, SendScoresCommand $message): void
    {
        //This is only preparing message to be dispatched, search for flush to see when messages are actually sent
        $this->scoringEventsDispatcher->dispatchScoresSubmitted(
            $deliveryExecution,
            $message->getScorerId(),
            $message->getType(),
            $message->isSuspicious(),
            $message->isNotEnoughBasisForAssessment(),
            $message->isAdministrative()
        );
    }
}
