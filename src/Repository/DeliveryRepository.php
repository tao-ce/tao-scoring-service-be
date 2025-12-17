<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Entity\Delivery;
use App\Domain\Exception\DeliveryNotFoundException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Delivery find($id, $lockMode = null, $lockVersion = null)
 * @method Delivery findOneBy(array $criteria, array $orderBy = null)
 */
class DeliveryRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Delivery::class);
    }

    /**
     * @throws DeliveryNotFoundException
     */
    public function findByTaoIdentifier(string $taoIdentifier, string $tenantId): Delivery
    {
        $delivery = $this->findOneBy([
            'taoIdentifier' => $taoIdentifier,
            'tenantId' => $tenantId,
        ]);

        if (null === $delivery) {
            throw DeliveryNotFoundException::fromFindByTaoIdentifier($taoIdentifier, $tenantId);
        }

        return $delivery;
    }

    public function findAllWithoutIndividualResponseHandlerHavingResponses(string $tenantId): array
    {
        $query = $this->createQueryBuilder('d')
            ->join('d.deliveryExecutions', 'de')
            ->leftJoin('d.responseHandler', 'rh')
            ->where('de.current = :deliveryExecutionCurrent')
            ->andWhere('rh.id IS NULL')
            ->andWhere('d.tenantId = :tenantId')
            ->setParameter('deliveryExecutionCurrent', true)
            ->setParameter('tenantId', $tenantId)
            ->groupBy('d.id')
            ->getQuery();

        return $query->getResult();
    }
}
