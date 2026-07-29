<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableTest;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ScorableTest find($id, $lockMode = null, $lockVersion = null)
 * @method ScorableTest[] findBy(array $criteria, ?array $orderBy = null, $limit = null, $offset = null)
 * @method ScorableTest findOneBy(array $criteria, array $orderBy = null)
 */
class ScorableTestRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ScorableTest::class);
    }

    public function countByStatusSchedule(DeliveryExecution $deliveryExecution): int
    {
        return (int) $this->createQueryBuilder('st')
            ->select('COUNT(st)')
            ->where('st.status = :status')
            ->andWhere('st.deliveryExecution = :deliveryExecution')
            ->setParameter('status', ScorableTest::STATUS_SCHEDULED)
            ->setParameter('deliveryExecution', $deliveryExecution)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
