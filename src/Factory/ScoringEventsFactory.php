<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\DeliveryExecution;

use App\Domain\ValueObject\TaskType;
use OAT\Library\GraderMessengerBridge\Message\Event\ScoringEvent\DeliveryExecutionNotEnoughBasisScoringEvent;
use OAT\Library\GraderMessengerBridge\Message\Event\ScoringEvent\ReviewerRequiredScoringEvent;
use OAT\Library\GraderMessengerBridge\Message\Event\ScoringEvent\ScorerRequiredScoringEvent;
use OAT\Library\GraderMessengerBridge\Message\Event\ScoringEvent\ScoresSubmittedScoringEvent;
use OAT\Library\GraderMessengerBridge\Message\Event\ScoringEvent\ScoringStrategyFailedScoringEvent;
use OAT\Library\GraderMessengerBridge\Message\Event\ScoringEvent\ScoringStrategySuccessfulScoringEvent;

class ScoringEventsFactory
{

    public function createScoresSubmittedScoringEvent(
        DeliveryExecution $deliveryExecution,
        string $scorerId,
        TaskType $taskType,
        bool $suspicious = false,
        bool $notEnoughBasisForAssessment = false,
        bool $isAdministrative = false,
    ): ScoresSubmittedScoringEvent
    {
        return new ScoresSubmittedScoringEvent(
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getTaoIdentifier(),
            $scorerId,
            $taskType->asString(),
            $suspicious,
            $notEnoughBasisForAssessment,
            $deliveryExecution->isAppeal(),
            $isAdministrative
        );
    }

    public function createReviewRequiredScoringEvent(DeliveryExecution $deliveryExecution, bool $isAdministrative, string $eventMessage = ''): ReviewerRequiredScoringEvent
    {
        return new ReviewerRequiredScoringEvent(
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getTaoIdentifier(),
            $deliveryExecution->getScoringStrategy()->asString(),
            $eventMessage,
            $isAdministrative,
        );
    }

    public function createScorerRequiredScoringEvent(DeliveryExecution $deliveryExecution, bool $isAdministrative, string $eventMessage = ''): ScorerRequiredScoringEvent
    {
        return new ScorerRequiredScoringEvent(
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getTaoIdentifier(),
            $deliveryExecution->getScoringStrategy()->asString(),
            $eventMessage,
            $isAdministrative,
        );
    }

    public function createScoringStrategyFailedScoringEvent(DeliveryExecution $deliveryExecution, bool $isAdministrative, string $eventMessage = ''): ScoringStrategyFailedScoringEvent
    {
        return new ScoringStrategyFailedScoringEvent(
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getTaoIdentifier(),
            $deliveryExecution->getScoringStrategy()->asString(),
            $eventMessage,
            $isAdministrative,
        );
    }

    public function createScoringStrategySuccessfulScoringEvent(DeliveryExecution $deliveryExecution, bool $isAdministrative, string $eventMessage = ''): ScoringStrategySuccessfulScoringEvent
    {
        return new ScoringStrategySuccessfulScoringEvent(
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getTaoIdentifier(),
            $deliveryExecution->getScoringStrategy()->asString(),
            $eventMessage,
            $isAdministrative,
        );
    }

    public function createNotEnoughBasisScoringEvent(DeliveryExecution $deliveryExecution, bool $isAdministrative, string $eventMessage = ''): DeliveryExecutionNotEnoughBasisScoringEvent
    {
        return new DeliveryExecutionNotEnoughBasisScoringEvent(
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getTaoIdentifier(),
            $deliveryExecution->getScoringStrategy()->asString(),
            $eventMessage,
            $isAdministrative,
        );
    }
}
