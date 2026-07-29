<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Factory;

use App\Domain\Entity\DeliveryExecution;
use App\Scoring\Factory\Exception\ScorableItemScoreCollectionFactoryException;
use App\Scoring\Model\ScorableItemScoreCollection;

class ScorableItemScoreCollectionFactory
{
    /**
     * @throws ScorableItemScoreCollectionFactoryException
     */
    public function create(
        string $scorableItemId,
        array $outcomeDeclarations,
        DeliveryExecution $deliveryExecution,
        bool $isSuspicious,
        bool $hasNotEnoughBasisForAssessment,
        bool $isAppeal,
        ?string $notEnoughBasisForAssessmentNote,
        bool $isAdministrative,
    ): ScorableItemScoreCollection
    {
        $scorableItem = $deliveryExecution->getScorableItemById($scorableItemId);

        if (null === $scorableItem) {
            throw ScorableItemScoreCollectionFactoryException::scorableItemNotFound($scorableItemId, $deliveryExecution->getTaoIdentifier());
        }

        return new ScorableItemScoreCollection(
            $scorableItem,
            $outcomeDeclarations,
            $isSuspicious,
            $hasNotEnoughBasisForAssessment,
            $isAppeal,
            $notEnoughBasisForAssessmentNote,
            $isAdministrative,
        );
    }
}
