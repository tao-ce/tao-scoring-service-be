<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Collection\ScorableItems;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItemSubmission;
use App\Domain\ValueObject\TaskType;
use Doctrine\ORM\Query\ResultSetMappingBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ScorableItemSubmission find($id, $lockMode = null, $lockVersion = null)
 * @method ScorableItemSubmission[] findBy(array $criteria, ?array $orderBy = null, $limit = null, $offset = null)
 * @method ScorableItemSubmission findOneBy(array $criteria, array $orderBy = null)
 */
class ScorableItemSubmissionRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ScorableItemSubmission::class);
    }

    public function removeUserScoresForDeliveryExecution(string $scorerId, DeliveryExecution $deliveryExecution): void
    {
        //TODO: failing test because fixtures use SQLite not supporting USING
        $stmt =
            <<<EOT
                DELETE FROM scorable_item_submissions sis 
                USING scorable_items si 
                WHERE sis.scorable_item_id = si.id
                AND sis.scorer_id = :scorerId 
                AND si.delivery_execution_id = :deliveryExecutionId
            EOT;

        $this->getEntityManager()->getConnection()->executeStatement(
            $stmt,
            ['scorerId' => $scorerId, 'deliveryExecutionId' => $deliveryExecution->getId()]
        );
    }

    public function findNewestScorableItemsSubmissions(ScorableItems $scorableItems): array
    {

        //alternative query

/*        $stmt =
            <<<EOT
                SELECT * FROM scorable_item_submissions 
                WHERE (scorable_item_id, submitted_at) IN (
                    SELECT scorable_item_id, MAX(submitted_at)
                    FROM scorable_item_submissions
                    WHERE scorable_item_id IN (:scorableItemIds)
                    GROUP BY scorable_item_id
                )
                ORDER BY id DESC
                LIMIT :limit
            EOT;
        */

        $stmt =
            <<<EOT
                SELECT * FROM scorable_item_submissions sis
                JOIN (
                    SELECT sub_sis.scorable_item_id, MAX(sub_sis.submitted_at) AS latest_submission
                    FROM scorable_item_submissions sub_sis
                    WHERE sub_sis.scorable_item_id IN (:scorableItemIds)
                    GROUP BY sub_sis.scorable_item_id
                ) AS latest_submissions
                ON sis.scorable_item_id = latest_submissions.scorable_item_id
                AND sis.submitted_at = latest_submissions.latest_submission
                ORDER BY sis.id DESC
                LIMIT :limit
            EOT;


        $rsm = new ResultSetMappingBuilder($this->getEntityManager());
        $rsm->addRootEntityFromClassMetadata(ScorableItemSubmission::class, 'sis');

        $query = $this->getEntityManager()->createNativeQuery($stmt, $rsm);
        $query->setParameter('scorableItemIds', $scorableItems->getIds());
        $query->setParameter('limit', $scorableItems->count());

        return $query->getResult();
    }

    public function findAllScorableItemsSubmissions(ScorableItems $scorableItems, TaskType $taskType): array
    {
        return $this->createQueryBuilder('sis')
            ->select()
            ->where('sis.scorableItem IN(:scorableItems)')
            ->andWhere('sis.taskType = :taskType')
            ->orderBy('sis.submittedAt', 'DESC')
            ->setParameter('scorableItems', $scorableItems->toArray())
            ->setParameter('taskType', $taskType->asString())
            ->getQuery()
            ->getResult();
    }
}
