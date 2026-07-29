<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Submission;

use App\Factory\ScorableElementSubmissionFactory;
use App\Repository\ScorableElementSubmissionRepository;
use App\Scoring\Model\ScorableItemScoreCollection;
use App\Scoring\Model\ScorableTestScoreCollection;
use Doctrine\ORM\ORMException;
use Psr\Log\LoggerInterface;

class ScorableElementSubmissionCreator
{
    public function __construct(
        private readonly ScorableElementSubmissionFactory $scorableElementSubmissionFactory,
        private readonly ScorableElementSubmissionRepository $scorableElementSubmissionRepository,
        private readonly LoggerInterface $logger,
    ) { }

    /**
     * @throws ORMException
     */
    public function createScorableItemSubmissionFromCollection(
        string $scorerId,
        string $taskType,
        ScorableItemScoreCollection $scoreCollection,
    ): void
    {
        $scorableItem = $scoreCollection->getScorableItem();
        $scorableItemSubmission = $this->scorableElementSubmissionFactory->createScorableItemSubmission(
            $scorerId,
            $taskType,
            $scorableItem,
            $scoreCollection->isSuspicious(),
            $scoreCollection->hasNotEnoughBasisForAssessment(),
            $scoreCollection->getOutcomeDeclarations(),
            $scoreCollection->isAppeal(),
            $scoreCollection->isAdministrative(),
        );

        if (($note = $scoreCollection->getNotEnoughBasisForAssessmentNote()) !== null) {
            $scorableItemSubmission->setNotEnoughBasisForAssessmentNote($note);
        }

        $this->scorableElementSubmissionRepository->persist($scorableItemSubmission);
        $this->scorableElementSubmissionRepository->flush();

        $this->logger->debug(
            sprintf(
                'ScorableElementSubmission of type %s created for scorer `%s` and ScorableItem %s for DeliveryExecution %s',
                $taskType,
                $scorerId,
                $scorableItem->getQtiIdentifier(),
                $scorableItem->getDeliveryExecution()->getTaoIdentifier()
            )
        );
    }

    /**
     * @throws ORMException
     */
    public function createScorableTestSubmissionFromCollection(
        string $scorerId,
        string $taskType,
        ScorableTestScoreCollection $scoreCollection,
    ): void
    {
        $scorableTest = $scoreCollection->getScorableTest();
        $scorableTestSubmission = $this->scorableElementSubmissionFactory->createScorableTestSubmission(
            $scorerId,
            $taskType,
            $scorableTest,
            $scoreCollection->isSuspicious(),
            $scoreCollection->hasNotEnoughBasisForAssessment(),
            $scoreCollection->getOutcomeDeclarations(),
            $scoreCollection->isAppeal(),
            $scoreCollection->isAdministrative(),
        );

        if (($note = $scoreCollection->getNotEnoughBasisForAssessmentNote()) !== null) {
            $scorableTestSubmission->setNotEnoughBasisForAssessmentNote($note);
        }

        $this->scorableElementSubmissionRepository->persist($scorableTestSubmission);
        $this->scorableElementSubmissionRepository->flush();

        $this->logger->debug(
            sprintf(
                'ScorableElementSubmission of type %s created for scorer `%s` and ScorableTest %s for DeliveryExecution %s',
                $taskType,
                $scorerId,
                $scorableTest->getTestIdentifier(),
                $scorableTest->getDeliveryExecution()->getTaoIdentifier()
            )
        );
    }
}
