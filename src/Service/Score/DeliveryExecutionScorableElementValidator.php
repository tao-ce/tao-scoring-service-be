<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Score;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableTest;
use App\Domain\Exception\ScoringEngineValidatorException;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;

class DeliveryExecutionScorableElementValidator
{
    public function validate(DeliveryExecution $deliveryExecution, AssessmentItemInterface $item): void
    {
        $scorableItem = $deliveryExecution->getScorableItemById($item->getIdentifier());

        if (null === $scorableItem) {
            throw ScoringEngineValidatorException::itemDoesNoExist(
                $item->getIdentifier(),
                $deliveryExecution->getTaoIdentifier()
            );
        }

        $this->validateStatus($scorableItem);
    }

    private function validateStatus(ScorableItem $scorableItem): void
    {
        if (ScorableItem::STATUS_SCHEDULED !== $scorableItem->getStatus()) {
            throw ScoringEngineValidatorException::elementHasNoScheduleStatus($scorableItem->getQtiIdentifier());
        }
    }

    public function validateTest(DeliveryExecution $deliveryExecution, AssessmentTestInterface $test): void
    {
        $scorableTest = $deliveryExecution->getScorableTest();

        if ($scorableTest->getTestIdentifier() !== $test->getIdentifier()) {
            throw ScoringEngineValidatorException::testDoesNotMatch(
                $test->getIdentifier(),
                $deliveryExecution->getTaoIdentifier()
            );
        }

        $this->validateTestStatus($scorableTest);
    }

    private function validateTestStatus(ScorableTest $scorableTest): void
    {
        if (ScorableTest::STATUS_SCHEDULED !== $scorableTest->getStatus()) {
            throw ScoringEngineValidatorException::elementHasNoScheduleStatus($scorableTest->getTestIdentifier());
        }
    }
}
