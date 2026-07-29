<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\DataPolicy;

use App\Service\DataPolicy\DataPolicyTestResultsCleaner;
use Doctrine\DBAL\Connection;
use InvalidArgumentException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DataPolicyTestResultsCleanerTest extends TestCase
{
    private Connection|MockObject $connection;
    private DataPolicyTestResultsCleaner $subject;

    protected function setUp(): void
    {
        $this->connection = $this->createMock(Connection::class);
        $this->subject = new DataPolicyTestResultsCleaner($this->connection);
    }

    public function testIsFullyRemovedReturnsTrueWhenNoRecordsExist(): void
    {
        $this->connection->expects(self::once())
            ->method('fetchOne')
            ->willReturn('0');

        self::assertTrue($this->subject->isFullyRemoved('user-42'));
    }

    public function testIsFullyRemovedReturnsFalseWhenRecordsExist(): void
    {
        $this->connection->expects(self::once())
            ->method('fetchOne')
            ->willReturn('5');

        self::assertFalse($this->subject->isFullyRemoved('user-42'));
    }

    public function testIsFullyRemovedThrowsOnEmptyDataSubjectRawId(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('dataSubjectRawId must be non-empty.');

        $this->subject->isFullyRemoved('');
    }

    public function testDeleteDeliveryExecutionsCommitsOnSuccess(): void
    {
        $this->connection->expects(self::once())->method('beginTransaction');

        $this->connection->expects(self::atLeastOnce())
            ->method('fetchFirstColumn')
            ->willReturn([]);

        $this->connection->expects(self::once())->method('commit');
        $this->connection->expects(self::never())->method('rollBack');

        $this->subject->deleteDeliveryExecutions(['de-1']);
    }

    public function testDeleteDeliveryExecutionsRollsBackOnException(): void
    {
        $this->connection->expects(self::once())->method('beginTransaction');

        $this->connection->method('fetchFirstColumn')
            ->willThrowException(new RuntimeException('DB error'));

        $this->connection->expects(self::once())->method('rollBack');
        $this->connection->expects(self::never())->method('commit');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DB error');

        $this->subject->deleteDeliveryExecutions(['de-1']);
    }

    public function testDeleteDeliveryExecutionsDeletesRelatedDataWhenFound(): void
    {
        $this->connection->expects(self::once())->method('beginTransaction');
        $this->connection->expects(self::once())->method('commit');

        $this->connection->method('fetchFirstColumn')
            ->willReturnCallback(function (string $sql) {
                if (str_contains($sql, 'FROM delivery_executions')) {
                    return [10, 20];
                }
                if (str_contains($sql, 'FROM scorable_items')) {
                    return [100, 200];
                }
                if (str_contains($sql, 'FROM scorable_tests')) {
                    return [300];
                }

                return [];
            });

        $deletedTables = [];
        $this->connection->method('executeStatement')
            ->willReturnCallback(function (string $sql) use (&$deletedTables) {
                if (preg_match('/DELETE FROM (\S+)/', $sql, $matches)) {
                    $deletedTables[] = $matches[1];
                }

                return 1;
            });

        $this->subject->deleteDeliveryExecutions(['tao-de-1', 'tao-de-2']);

        self::assertContains('scorable_element_submissions', $deletedTables);
        self::assertContains('scorable_element_schedules', $deletedTables);
        self::assertContains('scorable_items', $deletedTables);
        self::assertContains('scorable_tests', $deletedTables);
        self::assertContains('delivery_executions', $deletedTables);
    }

    public function testDeleteDeliveryExecutionsSkipsCleanupWhenNoDbIdsFound(): void
    {
        $this->connection->expects(self::once())->method('beginTransaction');
        $this->connection->expects(self::once())->method('commit');

        $this->connection->method('fetchFirstColumn')->willReturn([]);

        $this->connection->expects(self::never())->method('executeStatement');

        $this->subject->deleteDeliveryExecutions(['non-existent']);
    }
}
