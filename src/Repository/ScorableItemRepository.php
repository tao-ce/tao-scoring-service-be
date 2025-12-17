<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\Exception\ScorableItemNotFoundException;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ScorableItem find($id, $lockMode = null, $lockVersion = null)
 * @method ScorableItem[] findBy(array $criteria, ?array $orderBy = null, $limit = null, $offset = null)
 * @method ScorableItem findOneBy(array $criteria, array $orderBy = null)
 */
class ScorableItemRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ScorableItem::class);
    }

    /**
     * @throws NonUniqueResultException
     */
    public function findByQtiIdentifier(string $qtiIdentifier, DeliveryExecution $deliveryExecution): ScorableItem
    {
        $scorableItem = $this->createQueryBuilder('si')
            ->where('si.qtiIdentifier = :qtiIdentifier')
            ->andWhere('si.status != :statusCancelled')
            ->andWhere('si.deliveryExecution = :deliveryExecution')
            ->setParameter('qtiIdentifier', $qtiIdentifier)
            ->setParameter('statusCancelled', ScorableItem::STATUS_CANCELLED)
            ->setParameter('deliveryExecution', $deliveryExecution)
            ->getQuery()
            ->getOneOrNullResult();

        if (null === $scorableItem) {
            throw ScorableItemNotFoundException::fromFindByQtiIdentifier($qtiIdentifier, $deliveryExecution);
        }

        return $scorableItem;
    }

    public function countByStatusSchedule(DeliveryExecution $deliveryExecution): int
    {
        return (int) $this->createQueryBuilder('si')
            ->select('COUNT(si)')
            ->where('si.status = :status')
            ->andWhere('si.deliveryExecution = :deliveryExecution')
            ->setParameter('status', ScorableItem::STATUS_SCHEDULED)
            ->setParameter('deliveryExecution', $deliveryExecution)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
