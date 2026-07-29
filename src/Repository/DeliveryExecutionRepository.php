<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableElementSchedule;
use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableTest;
use App\Domain\Exception\DeliveryExecutionNotFoundException;
use DateTimeInterface;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method DeliveryExecution find($id, $lockMode = null, $lockVersion = null)
 * @method DeliveryExecution[] findBy(array $criteria, ?array $orderBy = null, $limit = null, $offset = null)
 * @method DeliveryExecution findOneBy(array $criteria, array $orderBy = null)
 */
class DeliveryExecutionRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeliveryExecution::class);
    }

    /**
     * @throws NonUniqueResultException
     */
    public function findById(int $id, string $tenantId): DeliveryExecution
    {
        $deliveryExecution = $this->createQueryBuilder('de')
            ->join('de.delivery', 'd')
            ->where('de.id = :id')
            ->andWhere('d.tenantId = :tenantId')
            ->setParameter('id', $id)
            ->setParameter('tenantId', $tenantId)
            ->getQuery()
            ->getOneOrNullResult();

        if (null === $deliveryExecution) {
            throw DeliveryExecutionNotFoundException::fromFindById($id, $tenantId);
        }

        return $deliveryExecution;
    }

    /**
     * @throws NonUniqueResultException
     * @throws DeliveryExecutionNotFoundException
     */
    public function findByTaoIdentifier(string $taoIdentifier, int $attempt, string $tenantId): DeliveryExecution
    {
        $deliveryExecution = $this->createQueryBuilder('de')
            ->select('de')
            ->join('de.delivery', 'd')
            ->where('d.tenantId = :tenantId')
            ->andWhere('de.taoIdentifier = :taoIdentifier')
            ->andWhere('de.attempt = :attempt')
            ->setParameter('taoIdentifier', $taoIdentifier)
            ->setParameter('attempt', $attempt)
            ->setParameter('tenantId', $tenantId)
            ->getQuery()
            ->getOneOrNullResult();

        if (null === $deliveryExecution) {
            throw DeliveryExecutionNotFoundException::fromFindByTaoIdentifier($taoIdentifier, $tenantId);
        }

        return $deliveryExecution;
    }

    public function findMaxAttemptByTaoIdentifier(string $taoIdentifier, string $tenantId): int
    {
        $deliveryExecutionAttempt = $this->createQueryBuilder('de')
            ->select('MAX(de.attempt)')
            ->join('de.delivery', 'd')
            ->where('d.tenantId = :tenantId')
            ->andWhere('de.taoIdentifier = :taoIdentifier')
            ->setParameter('taoIdentifier', $taoIdentifier)
            ->setParameter('tenantId', $tenantId)
            ->getQuery()
            ->getSingleScalarResult();


        return $deliveryExecutionAttempt ?? 0;
    }

    /** @return DeliveryExecution[] */
    public function findByStatus(string $status): array
    {
        return $this->findBy([
            'status' => $status,
            'current' => true
        ]);
    }

    /**
     * @param string[] $deliveryTaoIdentifiers
     * @return DeliveryExecution[]
     */
    public function findAllByStatusDeliveryTaoIdentifier(
        string $status,
        array $deliveryTaoIdentifiers
    ): array {
        return $this->createQueryBuilder('de')
            ->join('de.delivery', 'delivery')
            ->where('de.status = :status')
            ->andWhere('delivery.taoIdentifier IN(:deliveryTaoIdentifier)')
            ->andWhere('de.current = true')
            ->setParameter('status', $status)
            ->setParameter('deliveryTaoIdentifier', $deliveryTaoIdentifiers)
            ->getQuery()
            ->getResult();
    }

    /**
     * @param string[] $taoIdentifiers
     * @return DeliveryExecution[]
     */
    public function findAllByStatusTaoIdentifier(
        string $status,
        array $taoIdentifiers
    ): array {
        return $this->createQueryBuilder('de')
            ->where('de.status = :status')
            ->andWhere('de.taoIdentifier IN(:taoIdentifier)')
            ->andWhere('de.current = true')
            ->setParameter('status', $status)
            ->setParameter('taoIdentifier', $taoIdentifiers)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return DeliveryExecution[]
     */
    public function findAllByScorableItemSchedule(DateTimeInterface $dateTime, int $limit): array
    {
        return $this->createQueryBuilder('de')
            ->innerJoin('de.scorableItems', 'si')
            ->leftJoin('si.scorableElementSchedules', 'ses')
            ->where('de.status = :deliveryExecutionStatus')
            ->andWhere('de.current = true')
            ->andWhere('si.status = :scorableItemStatus')
            ->andWhere('ses.status = :scorableElementScheduleStatus')
            ->andWhere('ses.schedule <= :datetime')
            ->groupBy('de.id')
            ->setParameter('deliveryExecutionStatus', DeliveryExecution::STATUS_PENDING)
            ->setParameter('scorableItemStatus', ScorableItem::STATUS_SCHEDULED)
            ->setParameter('scorableElementScheduleStatus', ScorableElementSchedule::STATUS_PENDING)
            ->setParameter('datetime', $dateTime)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return DeliveryExecution[]
     */
    public function findAllByScorableTestSchedule(DateTimeInterface $dateTime, int $limit): array
    {
        return $this->createQueryBuilder('de')
            ->innerJoin('de.scorableTest', 'st')
            ->leftJoin('st.scorableElementSchedules', 'ses')
            ->where('de.status = :deliveryExecutionStatus')
            ->andWhere('de.current = true')
            ->andWhere('st.status = :scorableTestStatus')
            ->andWhere('ses.status = :scorableElementScheduleStatus')
            ->andWhere('ses.schedule <= :datetime')
            ->groupBy('de.id')
            ->setParameter('deliveryExecutionStatus', DeliveryExecution::STATUS_PENDING)
            ->setParameter('scorableTestStatus', ScorableTest::STATUS_SCHEDULED)
            ->setParameter('scorableElementScheduleStatus', ScorableElementSchedule::STATUS_PENDING)
            ->setParameter('datetime', $dateTime)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}