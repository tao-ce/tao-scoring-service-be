<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures;

use App\Domain\Entity\Delivery;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class DeliveryFixture extends Fixture
{
    public const DELIVERY_1_REF = 'delivery1ref';
    public const DELIVERY_2_REF = 'delivery2ref';
    public const DELIVERY_3_REF = 'delivery3ref';
    public const DELIVERY_4_REF = 'delivery4ref';
    public const TAO_DELIVERY_IDENTIFIER_1 = 'taoDeliveryIdentifier1';
    public const TAO_DELIVERY_IDENTIFIER_2 = 'taoDeliveryIdentifier2';
    public const TAO_DELIVERY_IDENTIFIER_3 = 'taoDeliveryIdentifier3';
    public const TAO_DELIVERY_IDENTIFIER_4 = 'taoDeliveryIdentifier4';

    public function load(ObjectManager $manager): void
    {
        foreach ($this->getDeliveriesData() as $ref => $data) {
            [$taoDeliveryIdentifier, $testTitle, $testQtiIdentifier, $tenant] = $data;

            $delivery = new Delivery(
                $taoDeliveryIdentifier,
                $testTitle,
                $testQtiIdentifier,
                $tenant
            );

            $manager->persist($delivery);
            $this->setReference($ref, $delivery);
        }

        $manager->flush();
    }

    private function getDeliveriesData(): array
    {
        return [
            self::DELIVERY_1_REF => [self::TAO_DELIVERY_IDENTIFIER_1, 'testTitle1', 'qtiIdentifier1', 'tenant-1'],
            self::DELIVERY_2_REF => [self::TAO_DELIVERY_IDENTIFIER_2, 'testTitle2', 'qtiIdentifier2', 'tenant-1'],
            self::DELIVERY_3_REF => [self::TAO_DELIVERY_IDENTIFIER_3, 'testTitle3', 'qtiIdentifier3', 'tenant-2'],
            self::DELIVERY_4_REF => [self::TAO_DELIVERY_IDENTIFIER_4, 'testTitle4', 'qtiIdentifier4', 'tenant-2'],
        ];
    }
}
