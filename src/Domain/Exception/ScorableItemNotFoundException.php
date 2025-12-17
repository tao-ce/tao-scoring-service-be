<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Domain\Entity\DeliveryExecution;
use DomainException;

class ScorableItemNotFoundException extends DomainException
{
    public static function fromFindByQtiIdentifier(
        string $qtiIdentifier,
        DeliveryExecution $deliveryExecution
    ): self {
        return new self(
            sprintf(
                'Scorable Item with QTI identifier `%s` does not exist at Delivery Execution with ID `%s`',
                $qtiIdentifier,
                $deliveryExecution->getId()
            )
        );
    }
}
