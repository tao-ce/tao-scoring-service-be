<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Score;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\Exception\ScoringEngineValidatorException;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use Carbon\Carbon;

class DeliveryExecutionScorableItemValidator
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
            throw ScoringEngineValidatorException::itemHasNoScheduleStatus($scorableItem->getQtiIdentifier());
        }
    }
}
