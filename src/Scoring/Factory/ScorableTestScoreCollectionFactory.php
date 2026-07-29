<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Factory;

use App\Domain\Entity\DeliveryExecution;
use App\Scoring\Factory\Exception\ScorableTestScoreCollectionFactoryException;
use App\Scoring\Model\ScorableTestScoreCollection;

class ScorableTestScoreCollectionFactory
{
    /**
     * @throws ScorableTestScoreCollectionFactoryException
     */
    public function create(
        string $scorableTestQtiId,
        array $outcomeDeclarations,
        DeliveryExecution $deliveryExecution,
        bool $isSuspicious,
        bool $hasNotEnoughBasisForAssessment,
        bool $isAppeal,
        ?string $notEnoughBasisForAssessmentNote,
        bool $isAdministrative,
    ): ScorableTestScoreCollection
    {

        $scorableTest = $deliveryExecution->getScorableTest();

        if (null === $scorableTest) {
            throw ScorableTestScoreCollectionFactoryException::scorableTestNotFound($scorableTestQtiId, $deliveryExecution->getTaoIdentifier());
        }

        if ($scorableTestQtiId !== $scorableTest->getTestIdentifier()) {
            throw ScorableTestScoreCollectionFactoryException::scorableTestIdNotMatching($scorableTestQtiId, $deliveryExecution->getTaoIdentifier());
        }

        return new ScorableTestScoreCollection(
            $scorableTest,
            $outcomeDeclarations,
            $isSuspicious,
            $hasNotEnoughBasisForAssessment,
            $isAppeal,
            $notEnoughBasisForAssessmentNote,
            $isAdministrative,
        );
    }
}
