<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ScorableItemSubmission;

use App\Factory\ScorableItemSubmissionFactory;
use App\Repository\ScorableItemSubmissionRepository;
use App\Scoring\Model\ScorableItemScoreCollection;
use Doctrine\ORM\ORMException;
use Psr\Log\LoggerInterface;

class ScorableItemSubmissionCreator
{
    public function __construct(
        private readonly ScorableItemSubmissionFactory $scorableItemSubmissionFactory,
        private readonly ScorableItemSubmissionRepository $scorableItemSubmissionRepository,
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
        $scorableItemSubmission = $this->scorableItemSubmissionFactory->createScorableItemSubmission(
            $scorerId,
            $taskType,
            $scorableItem,
            $scoreCollection->getOutcomeDeclarations()
        );

        $this->scorableItemSubmissionRepository->persist($scorableItemSubmission);
        $this->scorableItemSubmissionRepository->flush();

        $this->logger->debug(
            sprintf(
                'ScorableItemSubmission of type %s created for scorer `%s` and ScorableItem %s for DeliveryExecution %s',
                $taskType,
                $scorerId,
                $scorableItem->getQtiIdentifier(),
                $scorableItem->getDeliveryExecution()->getTaoIdentifier()
            )
        );
    }
}
