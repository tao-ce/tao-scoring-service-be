<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);
namespace App\Service\Delivery;

use App\Domain\Entity\Delivery;
use App\Repository\DeliveryRepository;
use Psr\Log\LoggerInterface;

class DeliveryUpdater
{
    public function __construct(
        private readonly DeliveryRepository $deliveryRepository,
        private readonly LoggerInterface $logger
    ) { }

    public function updateDeliverySetTestLevelScorable(Delivery $delivery): void
    {
        $delivery->setIsTestLevelScorable(true);

        $this->deliveryRepository->persist($delivery);
        $this->deliveryRepository->flush();

        $this->logger->info(sprintf('Delivery %s set as test level scorable', $delivery->getId()));
    }

    public function updateDeliverySetItemLevelScorable(Delivery $delivery): void
    {
        $delivery->setIsItemLevelScorable(true);

        $this->deliveryRepository->persist($delivery);
        $this->deliveryRepository->flush();

        $this->logger->info(sprintf('Delivery %s set as item level scorable', $delivery->getId()));
    }
}
