<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Command;

use App\Ags\AgsScoreSender;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\DeliveryExecutionNotFoundException;
use App\Domain\Message\Command\SendAgsScoresCommand;
use App\Qti\AssessmentResult\Extractor\ScoreExtractor;
use App\Qti\AssessmentResult\Update\Calculation\AssessmentResultCalculator;
use App\Qti\AssessmentResult\Xml\AssessmentResultXmlParser;
use App\Repository\DeliveryExecutionRepository;
use Doctrine\ORM\NonUniqueResultException;
use League\Flysystem\FileNotFoundException;
use OAT\Library\Lti1p3Core\Exception\LtiExceptionInterface;
use Psr\Log\LoggerInterface;
use qtism\data\storage\xml\XmlStorageException;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;
use Throwable;

class SendAgsScoresCommandHandler implements MessageHandlerInterface
{
    public function __construct(
        private DeliveryExecutionRepository $deliveryExecutionRepository,
        private AssessmentResultXmlParser $assessmentResultXmlParser,
        private AssessmentResultCalculator $assessmentResultsCalculator,
        private ScoreExtractor $scoreExtractor,
        private AgsScoreSender $agsScoreSender,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @throws FileNotFoundException
     * @throws XmlStorageException
     * @throws LtiExceptionInterface
     * @throws NonUniqueResultException
     */
    public function __invoke(SendAgsScoresCommand $command): void
    {
        try {
            $deliveryExecution = $this->getDeliveryExecution($command->getDeliveryExecutionId());
        } catch (DeliveryExecutionNotFoundException $exception) {
            $this->logger->debug($exception->getMessage());

            throw $exception;
        }

        if ($deliveryExecution->getLtiAgsClaim() === []) {
            $this->logger->debug(sprintf(
                'AGS claim is not defined for the Delivery Execution with ID %d',
                $command->getDeliveryExecutionId(),
            ));

            return;
        }

        try {
            $resultUpdate = $this->assessmentResultsCalculator->recalculateResults($deliveryExecution, $deliveryExecution->isAppeal());
        } catch (Throwable $exception) {
            $this->logger->error(sprintf(
                'Unable to recalculate results for %d delivery execution',
                $command->getDeliveryExecutionId(),
            ));

            throw new UnrecoverableMessageHandlingException($exception->getMessage());
        }

        $assessmentResult = $this->assessmentResultXmlParser->parse($deliveryExecution->getAssessmentResultPath());
        $extractedScore = $this->scoreExtractor->extract($assessmentResult, $resultUpdate);

        $this->agsScoreSender->send(
            $deliveryExecution,
            $extractedScore->getScore(),
            $extractedScore->getMaxScore()
        );

        $this->logger->debug(sprintf(
            'Done sending AGS scores for Delivery Execution with ID `%d`',
            $deliveryExecution->getId()
        ));
    }

    /**
     * @throws DeliveryExecutionNotFoundException
     */
    private function getDeliveryExecution(int $id): DeliveryExecution
    {
        $deliveryExecution = $this->deliveryExecutionRepository->find($id);

        if (!$deliveryExecution) {
            throw DeliveryExecutionNotFoundException::unableToFindDeliveryExecution($id);
        }

        return $deliveryExecution;
    }
}
