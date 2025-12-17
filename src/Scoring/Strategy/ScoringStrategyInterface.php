<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Strategy;

use App\Domain\Entity\DeliveryExecution;
use App\Scoring\Exception\ScoringStrategyRunException;
use Doctrine\ORM\Exception\ORMException;

interface ScoringStrategyInterface
{
    public function getName(): string;

    public function supports(DeliveryExecution $deliveryExecution): bool;

    /**
     * @throws ORMException
     * @throws ScoringStrategyRunException
     */
    public function run(DeliveryExecution $deliveryExecution): void;
}
