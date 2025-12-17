<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\DeliveryExecution;

use App\Domain\ValueObject\TaskType;
use OAT\Library\GraderMessengerBridge\Message\Event\ScoringEvent\ReviewerRequiredScoringEvent;
use OAT\Library\GraderMessengerBridge\Message\Event\ScoringEvent\ScorerRequiredScoringEvent;
use OAT\Library\GraderMessengerBridge\Message\Event\ScoringEvent\ScoresSubmittedScoringEvent;
use OAT\Library\GraderMessengerBridge\Message\Event\ScoringEvent\ScoringStrategyFailedScoringEvent;
use OAT\Library\GraderMessengerBridge\Message\Event\ScoringEvent\ScoringStrategySuccessfulScoringEvent;

class ScoringEventsFactory
{

    public function createScoresSubmittedScoringEvent(DeliveryExecution $deliveryExecution, string $scorerId, TaskType $taskType): ScoresSubmittedScoringEvent
    {
        return new ScoresSubmittedScoringEvent(
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getTaoIdentifier(),
            $scorerId,
            $taskType->asString()
        );
    }

    public function createReviewRequiredScoringEvent(DeliveryExecution $deliveryExecution): ReviewerRequiredScoringEvent
    {
        return new ReviewerRequiredScoringEvent(
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getTaoIdentifier(),
            $deliveryExecution->getScoringStrategy()->asString(),
        );
    }

    public function createScorerRequiredScoringEvent(DeliveryExecution $deliveryExecution): ScorerRequiredScoringEvent
    {
        return new ScorerRequiredScoringEvent(
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getTaoIdentifier(),
            $deliveryExecution->getScoringStrategy()->asString(),
        );
    }

    public function createScoringStrategyFailedScoringEvent(DeliveryExecution $deliveryExecution, string $message): ScoringStrategyFailedScoringEvent
    {
        return new ScoringStrategyFailedScoringEvent(
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getTaoIdentifier(),
            $deliveryExecution->getScoringStrategy()->asString(),
            $message
        );
    }

    public function createScoringStrategySuccessfulScoringEvent(DeliveryExecution $deliveryExecution): ScoringStrategySuccessfulScoringEvent
    {
        return new ScoringStrategySuccessfulScoringEvent(
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getTaoIdentifier(),
            $deliveryExecution->getScoringStrategy()->asString()
        );
    }
}
