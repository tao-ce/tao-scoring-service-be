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
use Doctrine\Persistence\ObjectManager;

class SubmittedDeliveryExecutionFixture extends Fixture
{
    public const SUBMITTED_DELIVERY_EXECUTION_REFERENCE = 'submittedDeliveryExecution';
    public const SUBMITTED_DELIVERY_EXECUTION_REFERENCE_2 = 'submittedDeliveryExecution2';

    public const TAO_DELIVERY_IDENTIFIER = 'submittedTaoDeliveryIdentifier';

    public function load(ObjectManager $manager): void
    {
        $delivery = new Delivery(
            self::TAO_DELIVERY_IDENTIFIER,
            'testTitle',
            'testQtiIdentifier',
            'tenant-1'
        );

        ### 1 ###

        $deliveryExecution = new DeliveryExecution(
            'deliveryExecution_submitted',
            'testTaker_submitted',
            'assessmentResultPath_submitted',
            $delivery
        );

        $deliveryExecution->setStatus(DeliveryExecution::STATUS_SUBMITTED);
        $delivery->addDeliveryExecution($deliveryExecution);
        $manager->persist($deliveryExecution);

        $this->setReference(
            self::SUBMITTED_DELIVERY_EXECUTION_REFERENCE,
            $deliveryExecution
        );

        ### 2 ###

        $deliveryExecution2 = new DeliveryExecution(
            'deliveryExecution_submitted_2',
            'testTaker_submitted_2',
            'assessmentResultPath_submitted_2',
            $delivery
        );

        $deliveryExecution2->setStatus(DeliveryExecution::STATUS_SUBMITTED);
        $delivery->addDeliveryExecution($deliveryExecution2);
        $manager->persist($deliveryExecution2);

        $this->setReference(
            self::SUBMITTED_DELIVERY_EXECUTION_REFERENCE_2,
            $deliveryExecution2
        );

        $manager->persist($delivery);
        $manager->flush();
    }
}
