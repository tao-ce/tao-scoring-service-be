<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Event;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Message\Command\SendAgsScoresCommand;
use App\MessageHandler\AbstractMessageHandler;
use App\Qti\AssessmentResult\Update\Calculation\AssessmentResultCalculator;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Repository\DeliveryExecutionRepository;
use App\Scoring\Exception\ScoringStrategyRunException;
use App\Scoring\Strategy\ScoringStrategyManager;
use App\Service\DeliveryExecution\DeliveryExecutionStatusUpdater;
use App\Service\Result\ResultSubmitterRegistry;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Doctrine\ORM\ORMException;
use DomainException;
use Throwable;

class DeliveryExecutionRescoredEventHandler extends AbstractMessageHandler
{
    public function __construct(
        private DeliveryExecutionRepository $deliveryExecutionRepository,
        private ScoringStrategyManager $scoringStrategyManager,
        private AssessmentResultCalculator $assessmentResultsCalculator,
        private DeliveryExecutionStatusUpdater $deliveryExecutionStatusUpdater,
        private ResultSubmitterRegistry $resultSubmitterRegistry,
        private MessageBusInterface $messageBus,
        Connection $connection,
        LoggerInterface $logger
    ) {
        parent::__construct($connection, $logger);
    }

    /**
     * @throws Throwable
     * @throws ORMException
     */
    public function handleMessage($message): void
    {
        try {
            $deliveryExecution = $this->getDeliveryExecutionById($message->getTaoDeliveryExecutionId(), $message->getTenantId());

            if (!$deliveryExecution->isCurrent()) {
                $this->logger->info(
                    sprintf(
                        '[T:%s] Delivery execution `%s` is not current, skipping DeliveryExecutionRescoredEvent handling',
                        $deliveryExecution->getTenantId(),
                        $deliveryExecution->getTaoIdentifier()
                    )
                );

                return;
            }

            if (!$deliveryExecution->isStatusCalculating()
            ) {
                $this->logger->error(
                    sprintf(
                        '[T:%s] Delivery execution `%s` cannot be processed due to status `%s`, status `%s` expected',
                        $deliveryExecution->getTenantId(),
                        $deliveryExecution->getTaoIdentifier(),
                        $deliveryExecution->getStatus(),
                        DeliveryExecution::STATUS_CALCULATION
                    )
                );

                throw new DomainException(sprintf('[T:%s] Invalid DeliveryExecutionStatus', $deliveryExecution->getTenantId()));
            }

            $this->scoringStrategyManager->execute($deliveryExecution);

            if (!$deliveryExecution->isCompletelyScored()) {
                $this->logger->info(
                    sprintf(
                        '[T:%s] Delivery execution `%s` is not completely scored',
                        $deliveryExecution->getTenantId(),
                        $deliveryExecution->getTaoIdentifier()
                    )
                );
                $this->deliveryExecutionStatusUpdater->updateStatusToSent($deliveryExecution);

                return;
            }

            $oldAssessmentResultUpdate = null;

            if ($deliveryExecution->isAppeal()) {
                $assessmentResultUpdate = $this->getDeliveryExecutionAssessmentResultUpdate($deliveryExecution, true);
                $oldAssessmentResultUpdate = $this->getDeliveryExecutionAssessmentResultUpdate($deliveryExecution);
            } else {
                $assessmentResultUpdate = $this->getDeliveryExecutionAssessmentResultUpdate($deliveryExecution);
            }


            $this->submitDeliveryExecutionAssessmentResultUpdate($assessmentResultUpdate, $deliveryExecution, $oldAssessmentResultUpdate);

        } catch (ScoringStrategyRunException $exception) {

            $this->logger->info(
                sprintf(
                    '[T:%s] Delivery execution `%s` scoring was terminated: %s',
                    $deliveryExecution->getTenantId(),
                    $deliveryExecution->getTaoIdentifier(),
                    $exception->getMessage()
                )
            );

            $this->deliveryExecutionStatusUpdater->updateStatusToSent($deliveryExecution);

            return;
        }
        // We allow errors to go through as they will be caught in SendScoresCommandHandler
        // since DeliveryExecutionRescoredEvent in synchronous
    }

    /**
     * @throws Throwable
     */
    private function getDeliveryExecutionAssessmentResultUpdate(DeliveryExecution $deliveryExecution, bool $isAppeal = false): AssessmentResultUpdate
    {
        try {
            return $this->assessmentResultsCalculator->recalculateResults($deliveryExecution, $isAppeal);
        } catch (Throwable $exception) {

            $this->logger->error(
                sprintf(
                    '[T:%s] Error at recalculating results for delivery execution `%s` : %s',
                    $deliveryExecution->getTenantId(),
                    $deliveryExecution->getTaoIdentifier(),
                    $exception->getMessage()
                )
            );

            throw $exception;
        }
    }

    /**
     * @throws Throwable
     */
    private function submitDeliveryExecutionAssessmentResultUpdate(
        AssessmentResultUpdate $resultUpdate,
        DeliveryExecution $deliveryExecution,
        ?AssessmentResultUpdate $oldResultUpdate = null,
    ): void
    {
        try {
            $this->resultSubmitterRegistry->submitResult($resultUpdate, $deliveryExecution, $oldResultUpdate);
        } catch (Throwable $exception) {
            $this->deliveryExecutionStatusUpdater->updateStatusToError($deliveryExecution);

            $this->logger->error(
                sprintf(
                    '[T:%s] Failed submitting results for delivery execution `%s` : %s',
                    $deliveryExecution->getTenantId(),
                    $deliveryExecution->getTaoIdentifier(),
                    $exception->getMessage()
                )
            );

            throw $exception;
        }

        $this->markDeliveryExecutionSubmitted($deliveryExecution);

        if ($deliveryExecution->getLtiAgsClaim() !== null) {
            $this->messageBus->dispatch(new SendAgsScoresCommand($deliveryExecution->getId()));
        }
    }

    /**
     * @throws Throwable
     */
    private function getDeliveryExecutionById(int $id, string $tenantId): DeliveryExecution
    {
        try {
            return $this->deliveryExecutionRepository->findById($id, $tenantId);
        } catch (Throwable $exception) {
            $this->logger->error(
                sprintf(
                    '[T:%s] Error during lookup of delivery execution with ID `%d` : %s',
                    $tenantId,
                    $id,
                    $exception->getMessage()
                )
            );

            throw $exception;
        }
    }

    /**
     * @throws Throwable
     */
    private function markDeliveryExecutionSubmitted(DeliveryExecution $deliveryExecution): void
    {
        try {
            $this->deliveryExecutionStatusUpdater->updateStatusToSubmitted($deliveryExecution);

            $this->logger->info(
                sprintf(
                    '[T:%s] Delivery execution `%s` has been completely scored, results are successfully submitted',
                    $deliveryExecution->getTenantId(),
                    $deliveryExecution->getTaoIdentifier()
                )
            );
        } catch (Throwable $exception) {

            $this->logger->error(
                sprintf(
                    '[T:%s] Error during updating a status of delivery execution `%s`: %s',
                    $deliveryExecution->getTenantId(),
                    $deliveryExecution->getTaoIdentifier(),
                    $exception->getMessage()
                )
            );

            throw $exception;
        }
    }
}
