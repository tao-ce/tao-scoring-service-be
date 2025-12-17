<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Delivery;

use App\Domain\Entity\Delivery;
use App\Factory\DeliveryFactory;
use App\Repository\DeliveryRepository;
use Doctrine\ORM\ORMException;
use Psr\Log\LoggerInterface;

class DeliveryCreator
{
    /** @var DeliveryFactory */
    private $deliveryFactory;

    /** @var DeliveryRepository */
    private $deliveryRepository;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        DeliveryFactory $deliveryFactory,
        DeliveryRepository $deliveryRepository,
        LoggerInterface $logger
    ) {
        $this->deliveryFactory = $deliveryFactory;
        $this->deliveryRepository = $deliveryRepository;
        $this->logger = $logger;
    }

    /**
     * @throws ORMException
     */
    public function createDelivery(
        string $taoDeliveryId,
        string $testTitle,
        string $testQtiIdentifier,
        string $tenantId,
        ?string $defaultLocale,
        array $eligibleEngines
    ): Delivery {
        $delivery = $this->deliveryFactory->createDelivery(
            $taoDeliveryId,
            $testTitle,
            $testQtiIdentifier,
            $tenantId,
            $defaultLocale,
        );

        foreach ($eligibleEngines as $eligibleEngine) {
            $delivery->addEligibleEngine($eligibleEngine);
        }

        $this->deliveryRepository->persist($delivery);
        $this->deliveryRepository->flush();

        $this->logger->debug(
            sprintf(
                '[T:%s] Delivery `%s` of test `%s` with title `%s` has been created in database',
                $tenantId,
                $taoDeliveryId,
                $testQtiIdentifier,
                $testTitle
            )
        );

        return $delivery;
    }
}
