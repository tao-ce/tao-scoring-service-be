<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Strategy;

use App\Domain\Collection\ScorableItems;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableElementSubmission;
use App\Repository\ScorableElementSubmissionRepository;
use App\Scoring\Strategy\SimpleScoringStrategy;
use App\Service\ScoringEvent\ScoringEventsDispatcher;
use Doctrine\ORM\EntityManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class SimpleScoringStrategyTest extends TestCase
{
    public const TENANT_ID = 'tenant_id';
    public const TAO_DELIVERY_EXECUTION_ID = 'tao_delivery_execution_id';
    public const OUTCOME_DECLARATIONS = [
        ['outcomeDeclarationId' => 'SCORE', 'score' => 1],
        ['outcomeDeclarationId' => 'CONTENT', 'score' => 1]
    ];
    private ScorableElementSubmissionRepository|MockObject $scorableElementSubmissionRepositoryMock;
    private ScoringEventsDispatcher|MockObject $scoringEventsDispatcher;
    private EntityManager|MockObject $entityManagerMock;
    private LoggerInterface|MockObject $loggerMock;
    private SimpleScoringStrategy $subject;

    protected function setUp(): void
    {
        $this->scorableElementSubmissionRepositoryMock = $this->createMock(ScorableElementSubmissionRepository::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->scoringEventsDispatcher = $this->createMock(ScoringEventsDispatcher::class);
        $this->entityManagerMock = $this->createMock(EntityManager::class);

        $this->subject = new SimpleScoringStrategy(
            $this->scorableElementSubmissionRepositoryMock,
            $this->entityManagerMock,
            $this->scoringEventsDispatcher,
            $this->loggerMock
        );
    }
    public function testItRuns(): void
    {
        $scorableItemMock1 = $this->createMock(ScorableItem::class);
        $scorableItemMock1
            ->expects(self::once())
            ->method('setOutcomeDeclarations')
            ->with(self::OUTCOME_DECLARATIONS);

        $scorableItemMock1
            ->expects(self::once())
            ->method('setStatusScored');


        $scorableItemMock2 = $this->createMock(ScorableItem::class);
        $scorableItemMock2
            ->expects(self::once())
            ->method('setOutcomeDeclarations')
            ->with(self::OUTCOME_DECLARATIONS);

        $scorableItemMock2
            ->expects(self::once())
            ->method('setStatusScored');

        $scorableItemsCollection = new ScorableItems([$scorableItemMock1, $scorableItemMock2]);

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $deliveryExecutionMock->method('getTaoIdentifier')->willReturn(self::TAO_DELIVERY_EXECUTION_ID);
        $deliveryExecutionMock->method('getScorableItems')->willReturn($scorableItemsCollection);

        $scorableItemSubmissionMock1 = $this->createMock(ScorableElementSubmission::class);
        $scorableItemSubmissionMock1->expects(self::once())
            ->method('getScorableElement')
            ->willReturn($scorableItemMock1);

        $scorableItemSubmissionMock1
            ->expects($this->once())
            ->method('getOutcomeDeclarations')
            ->willReturn(
                self::OUTCOME_DECLARATIONS
            );

        $scorableItemSubmissionMock2 = $this->createMock(ScorableElementSubmission::class);
        $scorableItemSubmissionMock2->expects(self::once())
            ->method('getScorableElement')
            ->willReturn($scorableItemMock2);

        $scorableItemSubmissionMock2
            ->expects($this->once())
            ->method('getOutcomeDeclarations')
            ->willReturn(
                self::OUTCOME_DECLARATIONS
            );

        $this->scorableElementSubmissionRepositoryMock
            ->expects($this->once())
            ->method('findNewestScorableItemsSubmissions')
            ->willReturn([$scorableItemSubmissionMock1, $scorableItemSubmissionMock2]);

        $this->loggerMock
            ->expects(self::any())
            ->method('debug')
            ->with(
                sprintf(
                    '[T:%s] For DeliveryExecution %s with %s ScorableItems found %s ScorableElementSubmissions',
                    self::TENANT_ID,
                    self::TAO_DELIVERY_EXECUTION_ID,
                    2,
                    2
                )
            );

        $this->entityManagerMock
            ->expects(self::exactly(2))
            ->method('persist');

        $this->entityManagerMock
            ->expects(self::once())
            ->method('flush');

        $this->subject->run($deliveryExecutionMock);
    }
}
