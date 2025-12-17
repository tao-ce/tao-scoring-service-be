<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Factory;

use App\Domain\Entity\DeliveryExecution;
use App\Scoring\Model\ScorableDeliveryExecutionCollection;

class ScorableDeliveryExecutionCollectionFactory implements ScorableDeliveryExecutionCollectionFactoryInterface
{
    public function create(DeliveryExecution $deliveryExecution): ScorableDeliveryExecutionCollection
    {
        return new ScorableDeliveryExecutionCollection($deliveryExecution);
    }
}
