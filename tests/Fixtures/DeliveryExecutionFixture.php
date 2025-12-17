<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class DeliveryExecutionFixture extends Fixture
{
    public const DELIVERY_EXECUTION_REFERENCE_PREFIX = 'deliveryExecution';

    public const TAO_DELIVERY_IDENTIFIER = 'taoDeliveryIdentifier';

    public const NUM_TOTAL = 10;

    public function load(ObjectManager $manager): void
    {
        $delivery = new Delivery(
            self::TAO_DELIVERY_IDENTIFIER,
            'testTitle',
            'testQtiIdentifier',
            'tenant-1'
        );

        for ($i = 1; $i <= self::NUM_TOTAL; $i++) {
            $deliveryExecution = new DeliveryExecution(
                "deliveryExecution_$i",
                "testTaker_$i",
                "assessmentResultPath_$i",
                $delivery
            );
            $delivery->addDeliveryExecution($deliveryExecution);

            $this->setReference(
                sprintf('%s_%d', self::DELIVERY_EXECUTION_REFERENCE_PREFIX, $i),
                $deliveryExecution
            );
        }

        $manager->persist($delivery);
        $manager->flush();
    }
}
