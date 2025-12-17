<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Tests\Traits;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\ResponseHandler;
use Doctrine\Common\DataFixtures\AbstractFixture;
use LogicException;

/**
 * @method ResponseHandler|Delivery getReference(string $reference, string $className)
 * @method ResponseHandler|Delivery getFixtureByReference(string $reference, string $className)
 */
trait FixtureReferenceResolverTrait
{
    public function getResponseHandlerByReference(string $responseHandlerReference): ResponseHandler
    {
        return $this->getByReference($responseHandlerReference, ResponseHandler::class);
    }

    public function getDeliveryByReference(string $deliveryReference): Delivery
    {
        return $this->getByReference($deliveryReference, Delivery::class);
    }

    /**
     * @internal Use dedicated method instead.
     */
    public function getByReference(string $reference, string $className)
    {
        if ($this instanceof AbstractFixture) {
            return $this->getReference($reference, $className);
        }

        foreach (array_merge([$this], class_parents($this)) as $class) {
            if (in_array(DatabaseTestingTrait::class, class_uses($class), true)) {
                return $this->getFixtureByReference($reference, $className);
            }
        }

        throw new LogicException(
            sprintf('Unable to get reference from "%s" class', get_class($this))
        );
    }
}
