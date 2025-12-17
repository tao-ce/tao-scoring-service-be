<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\ResponseHandler;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class ResponseHandlerFixture extends Fixture implements DependentFixtureInterface
{
    public const RESPONSE_HANDLER_MATCH_ALL_1_REF = 'responseHandlerMatchAll1Ref';
    public const RESPONSE_HANDLER_MATCH_ALL_2_REF = 'responseHandlerMatchAll2Ref';
    public const RESPONSE_HANDLER_MATCH_DELIVERY_1_REF = 'responseHandlerMatchDelivery1Ref';
    public const RESPONSE_HANDLER_MATCH_DELIVERY_2_REF = 'responseHandlerMatchDelivery2Ref';
    public const PROCESSING_RULES_1 = [
        [
            'engine' => 'manual',
            'schedule' => '* * * * *',
        ],
    ];

    public function getDependencies(): array
    {
        return [
            DeliveryFixture::class
        ];
    }

    public function load(ObjectManager $manager): void
    {
        foreach ($this->getResponseHandlersData() as $ref => $data) {
            [$delivery, $processingRules, $tenant] = $data;

            $responseHandler = new ResponseHandler($delivery, $processingRules, $tenant);

            $manager->persist($responseHandler);
            $this->setReference($ref, $responseHandler);
        }

        $manager->flush();
    }

    private function getResponseHandlersData(): array
    {
        $tenant1 = 'tenant-1';
        $tenant2 = 'tenant-2';

        $deliveryTenant1 = $this->getReference(DeliveryFixture::DELIVERY_1_REF, Delivery::class);
        $deliveryTenant2 = $this->getReference(DeliveryFixture::DELIVERY_3_REF, Delivery::class);

        return [
            self::RESPONSE_HANDLER_MATCH_ALL_1_REF => [null, self::PROCESSING_RULES_1, $tenant1],
            self::RESPONSE_HANDLER_MATCH_DELIVERY_1_REF => [$deliveryTenant1, self::PROCESSING_RULES_1, $tenant1],
            self::RESPONSE_HANDLER_MATCH_ALL_2_REF => [null, self::PROCESSING_RULES_1, $tenant2],
            self::RESPONSE_HANDLER_MATCH_DELIVERY_2_REF => [$deliveryTenant2, self::PROCESSING_RULES_1, $tenant2],
        ];
    }
}
