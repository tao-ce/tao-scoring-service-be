<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\DataPolicy;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use InvalidArgumentException;
use Throwable;

final class DataPolicyTestResultsCleaner implements DataPolicyTestResultsCleanerInterface
{
    public function __construct(
        private Connection $connection,
    ) {}

    /**
     * Returns true when there is no remaining data for the user in Postgres.
     */
    public function isFullyRemoved(string $dataSubjectRawId): bool
    {
        if ($dataSubjectRawId === '') {
            throw new InvalidArgumentException('dataSubjectRawId must be non-empty.');
        }

        $count = (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM delivery_executions WHERE tao_test_taker_identifier = :userId',
            ['userId' => $dataSubjectRawId],
        );

        return $count === 0;
    }

    public function deleteDeliveryExecutions(array $deliveryExecutionIds): void
    {
        $this->connection->beginTransaction();

        try {
            // pass 1: delete by delivery execution id (tao_identifier)
            $dbDeliveryExecutions = $this->connection->fetchFirstColumn(
                'SELECT id FROM delivery_executions WHERE tao_identifier IN (:ids)',
                ['ids' => $deliveryExecutionIds],
                ['ids' => ArrayParameterType::STRING],
            );

            $this->deleteDeliveryExecutionAndRelatedData($dbDeliveryExecutions);

            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }

    public function deleteByUserLogin(string $login): void
    {
        if (empty($login)) {
            throw new InvalidArgumentException('login must be non-empty.');
        }

        $this->connection->beginTransaction();

        try {
            $dbDeliveryExecutions = $this->connection->fetchFirstColumn(
                'SELECT id FROM delivery_executions WHERE tao_test_taker_identifier IN (:login)',
                ['login' => $login],
            );

            $this->deleteDeliveryExecutionAndRelatedData($dbDeliveryExecutions);
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }


    /**
     * @param int[] $ids
     */
    private function deleteDeliveryExecutionAndRelatedData(array $ids): void
    {
        // skip if no deliveryExecutions
        if (empty($ids)) {
            return;
        }

        //
        // cleanup items
        $itemIds = array_map('intval', $this->connection->fetchFirstColumn(
            'SELECT id FROM scorable_items WHERE delivery_execution_id IN (:ids)',
            ['ids' => $ids],
            ['ids' => ArrayParameterType::INTEGER],
        ));
        if (!empty($itemIds)) {
            $this->deleteFromScoringElement('scorable_item_id', $itemIds);
            $this->connection->executeStatement(
                'DELETE FROM scorable_items WHERE id IN (:ids)',
                ['ids' => $itemIds],
                ['ids' => ArrayParameterType::INTEGER],
            );
        }

        //
        // cleanup tests
        $testIds = array_map('intval', $this->connection->fetchFirstColumn(
            'SELECT id FROM scorable_tests WHERE delivery_execution_id IN (:ids)',
            ['ids' => $ids],
            ['ids' => ArrayParameterType::INTEGER],
        ));
        if (!empty($testIds)) {
            $this->deleteFromScoringElement('scorable_test_id', $testIds);
            $this->connection->executeStatement(
                'DELETE FROM scorable_tests WHERE id IN (:ids)',
                ['ids' => $testIds],
                ['ids' => ArrayParameterType::INTEGER],
            );
        }

        //
        // cleanup source table
        $this->connection->executeStatement(
            'DELETE FROM delivery_executions WHERE id IN (:ids)',
            ['ids' => $ids],
            ['ids' => ArrayParameterType::INTEGER],
        );
    }

    private function deleteFromScoringElement(string $fkColumn, array $scorableElementIds): void
    {
        if (empty($scorableElementIds)) {
            return;
        }

        foreach (['scorable_element_submissions', 'scorable_element_schedules'] as $table) {
            $this->connection->executeStatement(
                sprintf('DELETE FROM %s WHERE %s IN (:ids)', $table, $fkColumn),
                ['ids' => $scorableElementIds],
                ['ids' => ArrayParameterType::INTEGER],
            );
        }
    }
}
