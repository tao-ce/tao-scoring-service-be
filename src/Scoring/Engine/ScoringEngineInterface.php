<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Engine;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableTest;
use App\Domain\ValueObject\ResponseHandler\EngineProcessingRule;
use App\Qti\AssessmentResult\AssessmentResponse;
use App\Domain\Entity\ScorableItem;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;

interface ScoringEngineInterface
{
    public function getName(): string;

    public function supports(AssessmentItemInterface $item): bool;

    public function supportsTest(AssessmentTestInterface $test): bool;

    public function deliver(Delivery $delivery, AssessmentItemInterface $item): void;

    public function flushDeliveries(): void;

    public function score(DeliveryExecution $deliveryExecution, AssessmentItemInterface $item, ScorableItem $scorableItem): void;

    public function scoreTest(DeliveryExecution $deliveryExecution, ScorableTest $scorableTest): void;

    public function flushResponses(): void;

    public function isValidEngineProcessingRule(EngineProcessingRule $engineProcessingRule): bool;

    public function validateResponse(AssessmentItemInterface $item, AssessmentResponse $response): bool;

    public function deliverTest(Delivery $delivery, AssessmentTestInterface $test): void;
}
