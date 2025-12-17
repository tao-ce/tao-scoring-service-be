<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\ScorableItem;
use App\Qti\AssessmentTest\AssessmentItemInterface;

class ScorableItemFactory
{
    public function createFromItem(AssessmentItemInterface $item): ScorableItem
    {
        $scorableItem = new ScorableItem($item->getIdentifier());

        $itemResponse = $item->getItemResponse();
        $response = $itemResponse ? $itemResponse->getResponses()->toArray() : null;
        if ($response) {
            $scorableItem->setResponse($response);
        }

        return $scorableItem;
    }
}
