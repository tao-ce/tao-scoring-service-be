<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Factory;

use App\Domain\Entity\Delivery;
use App\Scoring\Model\ScorableDeliveryCollection;

class ScorableDeliveryCollectionFactory implements ScorableDeliveryCollectionFactoryInterface
{
    public function create(Delivery $delivery): ScorableDeliveryCollection
    {
        return new ScorableDeliveryCollection($delivery);
    }
}
