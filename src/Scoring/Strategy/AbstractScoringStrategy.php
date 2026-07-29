<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Strategy;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\ValueObject\ScoringStrategy;
use App\Repository\ScorableElementSubmissionRepository;
use App\Scoring\Exception\ScoringStrategyRunException;
use App\Service\ScoringEvent\ScoringEventsDispatcher;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Psr\Log\LoggerInterface;

abstract class AbstractScoringStrategy implements ScoringStrategyInterface
{
    public function __construct(
        protected readonly ScorableElementSubmissionRepository $scorableElementSubmissionRepository,
        protected readonly EntityManagerInterface $entityManager,
        protected readonly ScoringEventsDispatcher $scoringEventsDispatcher,
        protected readonly LoggerInterface $logger,
    )
    { }
    public function supports(DeliveryExecution $deliveryExecution): bool
    {
        return $deliveryExecution->getScoringStrategy()->equalsTo(
            ScoringStrategy::fromString($this->getName())
        );
    }

    /**
     * @throws ORMException
     * @throws ScoringStrategyRunException
     */
    public abstract function run(DeliveryExecution $deliveryExecution): void;

    /**
     * @throws ScoringStrategyRunException
     */
    protected function notEnoughScoresForEvaluation(DeliveryExecution $deliveryExecution): void
    {
        throw ScoringStrategyRunException::fromNotEnoughScoresToEvaluate(
            $deliveryExecution->getTaoIdentifier(),
            $this->getName()
        );
    }

    /**
     * @throws ScoringStrategyRunException
     */
    protected function tooManyScoresForEvaluation(DeliveryExecution $deliveryExecution): void
    {
        throw ScoringStrategyRunException::fromToManyScoresToEvaluate(
            $deliveryExecution->getTaoIdentifier(),
            $this->getName()
        );
    }
}