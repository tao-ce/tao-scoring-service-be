<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Collection\ScorableElementSubmissionCollection;
use App\Domain\Collection\ScorableItems;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableElementSubmission;
use App\Domain\Entity\ScorableTest;
use App\Domain\ValueObject\TaskType;
use Doctrine\ORM\Query\ResultSetMappingBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ScorableElementSubmission find($id, $lockMode = null, $lockVersion = null)
 * @method ScorableElementSubmission[] findBy(array $criteria, ?array $orderBy = null, $limit = null, $offset = null)
 * @method ScorableElementSubmission findOneBy(array $criteria, array $orderBy = null)
 */
class ScorableElementSubmissionRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ScorableElementSubmission::class);
    }

    public function removeUserScoresForDeliveryExecution(string $scorerId, DeliveryExecution $deliveryExecution, bool $isAppeal = false): void
    {
        //TODO: failing test because fixtures use SQLite not supporting USING
        $stmt =
            <<<EOT
                DELETE FROM scorable_element_submissions ses 
                USING scorable_items si 
                WHERE ses.scorable_item_id = si.id
                AND ses.scorer_id = :scorerId 
                AND si.delivery_execution_id = :deliveryExecutionId
                AND ses.appeal = :appeal
            EOT;

        $this->getEntityManager()->getConnection()->executeStatement(
            $stmt,
            [
                'scorerId' => $scorerId,
                'deliveryExecutionId' => $deliveryExecution->getId(),
                'appeal' => $isAppeal ? 'true' : 'false'
            ]
        );

        $stmt =
            <<<EOT
                DELETE FROM scorable_element_submissions ses 
                USING scorable_tests st 
                WHERE ses.scorable_test_id = st.id
                AND ses.scorer_id = :scorerId 
                AND st.delivery_execution_id = :deliveryExecutionId
                AND ses.appeal = :appeal
            EOT;

        $this->getEntityManager()->getConnection()->executeStatement(
            $stmt,
            [
                'scorerId' => $scorerId,
                'deliveryExecutionId' => $deliveryExecution->getId(),
                'appeal' => $isAppeal ? 'true' : 'false'
            ]
        );
    }

    public function findNewestScorableItemsSubmissions(ScorableItems $scorableItems, bool $isAppeal = false): array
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
                SELECT * FROM scorable_element_submissions ses
                JOIN (
                    SELECT sub_ses.scorable_item_id, MAX(sub_ses.submitted_at) AS latest_submission
                    FROM scorable_element_submissions sub_ses
                    WHERE sub_ses.scorable_item_id IN (:scorableItemIds)
                    AND sub_ses.appeal = :appeal
                    GROUP BY sub_ses.scorable_item_id
                ) AS latest_submissions
                ON ses.scorable_item_id = latest_submissions.scorable_item_id
                AND ses.submitted_at = latest_submissions.latest_submission
                ORDER BY ses.id DESC
                LIMIT :limit
            EOT;


        $rsm = new ResultSetMappingBuilder($this->getEntityManager());
        $rsm->addRootEntityFromClassMetadata(ScorableElementSubmission::class, 'ses');

        $query = $this->getEntityManager()->createNativeQuery($stmt, $rsm);
        $query
            ->setParameter('scorableItemIds', $scorableItems->getIds())
            ->setParameter('limit', $scorableItems->count())
            ->setParameter('appeal', $isAppeal)
        ;

        return $query->getResult();
    }

    public function findNewestScorableTestSubmission(ScorableTest $scorableTest, bool $isAppeal = false): ?ScorableElementSubmission
    {
        return $this->createQueryBuilder('ses')
            ->select()
            ->where('ses.scorableTest = :scorableTest')
            ->andWhere('ses.appeal = :appeal')
            ->orderBy('ses.submittedAt', 'DESC')
            ->setMaxResults(1)
            ->setParameter('scorableTest', $scorableTest)
            ->setParameter('appeal', $isAppeal)
            ->getQuery()
            ->getOneOrNullResult();
    }


    public function findAllScorableItemsSubmissions(ScorableItems $scorableItems, TaskType $taskType, bool $isAppeal = false): ScorableElementSubmissionCollection
    {
        $submissions =  $this->createQueryBuilder('ses')
            ->select()
            ->where('ses.scorableItem IN(:scorableItems)')
            ->andWhere('ses.taskType = :taskType')
            ->andWhere('ses.appeal = :isAppeal')
            ->orderBy('ses.submittedAt', 'DESC')
            ->setParameter('scorableItems', $scorableItems->toArray())
            ->setParameter('taskType', $taskType->asString())
            ->setParameter('isAppeal', $isAppeal)
            ->getQuery()
            ->getResult();

        return new ScorableElementSubmissionCollection($submissions);
    }

    public function findAllScorableTestSubmissions(ScorableTest $scorableTest, TaskType $taskType, bool $isAppeal = false): ScorableElementSubmissionCollection
    {
        $submissions =  $this->createQueryBuilder('ses')
            ->select()
            ->where('ses.scorableTest = :scorableTest')
            ->andWhere('ses.taskType = :taskType')
            ->andWhere('ses.appeal = :isAppeal')
            ->orderBy('ses.submittedAt', 'DESC')
            ->setParameter('scorableTest', $scorableTest)
            ->setParameter('taskType', $taskType->asString())
            ->setParameter('isAppeal', $isAppeal)
            ->getQuery()
            ->getResult();

        return new ScorableElementSubmissionCollection($submissions);
    }
}
