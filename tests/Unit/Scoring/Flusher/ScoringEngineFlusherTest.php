<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Flusher;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Scoring\Flusher\ScoringEngineFlusher;
use App\Scoring\Model\ScorableDeliveryCollection;
use App\Scoring\Model\ScorableDeliveryExecutionCollection;
use App\Tests\Fixtures\DeliveryExecutionFixture;
use App\Tests\Fixtures\DeliveryFixture;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\LoggerTestingTrait;
use OAT\Library\GraderMessengerBridge\Interface\ScoringEngineNameInterface;
use OAT\Library\GraderMessengerBridge\Message\Command\CreateDeliveryCommand;
use OAT\Library\GraderMessengerBridge\Message\Command\CreateResponsesCommand;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class ScoringEngineFlusherTest extends KernelTestCase
{
    use LoggerTestingTrait;
    use DatabaseTestingTrait;

    private MessageBusInterface|MockObject $messageBusMock;
    private LoggerInterface|MockObject $loggerMock;
    private ScoringEngineFlusher $subjectManualScoringEngineFlusher;
    private ScoringEngineFlusher $subjectHblScoringEngineFlusher;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->messageBusMock = $this->createMock(MessageBusInterface::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subjectManualScoringEngineFlusher = new ScoringEngineFlusher(
            $this->messageBusMock,
            $this->loggerMock,
            ScoringEngineNameInterface::NAME_MANUAL,
        );

        $this->subjectHblScoringEngineFlusher = new ScoringEngineFlusher(
            $this->messageBusMock,
            $this->loggerMock,
            ScoringEngineNameInterface::NAME_HBL,
        );

        $this->addFixture(self::getContainer()->get(DeliveryFixture::class));
        $this->addFixture(self::getContainer()->get(DeliveryExecutionFixture::class));
        $this->executeFixtures();
    }

    public function testFlushDeliveryToManualScoringEngine(): void
    {
        $this->testFlushDelivery(ScoringEngineNameInterface::NAME_MANUAL);
    }

    public function testFlushDeliveryToHblScoringEngine(): void
    {
        $this->testFlushDelivery(ScoringEngineNameInterface::NAME_HBL);
    }

    public function testFlushResponsesToManualScoringEngine(): void
    {
        $this->testFlushResponses(ScoringEngineNameInterface::NAME_MANUAL);
    }

    public function testFlushResponsesToHblScoringEngine(): void
    {
        $this->testFlushResponses(ScoringEngineNameInterface::NAME_HBL);
    }

    public function testFlushSecondResponsesToManualScoringEngine(): void
    {
        $this->testFlushResponsesSecondAttempt(ScoringEngineNameInterface::NAME_MANUAL);
    }

    public function testFlushSecondResponsesToHblScoringEngine(): void
    {
        $this->testFlushResponsesSecondAttempt(ScoringEngineNameInterface::NAME_HBL);
    }

    public function testFlushResponsesToManualScoringEngineWithLocale(): void
    {
        $this->testFlushResponsesWithLocale(ScoringEngineNameInterface::NAME_MANUAL);
    }

    public function testFlushResponsesToHblScoringEngineWithLocale(): void
    {
        $this->testFlushResponsesWithLocale(ScoringEngineNameInterface::NAME_HBL);
    }

    private function testFlushDelivery(string $scoringEngineName): void
    {
        /** @var Delivery $delivery */
        $delivery = $this->getFixtureByReference(DeliveryFixture::DELIVERY_1_REF, Delivery::class);

        $command = new CreateDeliveryCommand(
            $delivery->getTenantId(),
            $delivery->getTaoIdentifier(),
            $delivery->getTestTitle(),
            $delivery->getTestQtiIdentifier(),
            $delivery->getReceivedAtTimestamp(),
            [[1], [2], [3]],
            [],
            $scoringEngineName
        );

        $collection = new ScorableDeliveryCollection($delivery);
        $collection->addItem([1]);
        $collection->addItem([2]);
        $collection->addItem([3]);

        $this->messageBusMock->expects(self::exactly(1))
            ->method('dispatch')
            ->withConsecutive(
                [self::isInstanceOf(CreateDeliveryCommand::class)]
            )
            ->willReturn(new Envelope($command));

        $this->subjectManualScoringEngineFlusher->flushDelivery($collection);
    }

    private function testFlushResponses(string $scoringEngineName): void
    {
        /** @var DeliveryExecution $deliveryExecution */
        $deliveryExecution = $this->getFixtureByReference(
            DeliveryExecutionFixture::DELIVERY_EXECUTION_REFERENCE_PREFIX . '_1',
            DeliveryExecution::class
        );

        $command = new CreateResponsesCommand(
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getDelivery()->getTaoIdentifier(),
            $deliveryExecution->getTaoIdentifier(),
            $deliveryExecution->getTaoTestTakerIdentifier(),
            $scoringEngineName,
            $deliveryExecution->getTaoTestTakerGroupIdentifier(),
            [[1], [2], [3]],
            []
        );

        $this->messageBusMock->expects(self::exactly(1))
            ->method('dispatch')
            ->withConsecutive(
                [self::isInstanceOf(CreateResponsesCommand::class)]
            )
            ->willReturn(new Envelope($command));

        $collection = new ScorableDeliveryExecutionCollection($deliveryExecution);
        $collection->addQtiIdentifier('1');
        $collection->addQtiIdentifier('2');
        $collection->addQtiIdentifier('3');

        $this->subjectManualScoringEngineFlusher->flushResponses($collection);
    }

    private function testFlushResponsesSecondAttempt(string $scoringEngineName): void
    {
        /** @var DeliveryExecution $deliveryExecution */
        $deliveryExecution = $this->getFixtureByReference(
            DeliveryExecutionFixture::DELIVERY_EXECUTION_REFERENCE_PREFIX . '_1',
            DeliveryExecution::class
        );

        $command = new CreateResponsesCommand(
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getDelivery()->getTaoIdentifier(),
            $deliveryExecution->getTaoIdentifier(),
            $deliveryExecution->getTaoTestTakerIdentifier(),
            $scoringEngineName,
            $deliveryExecution->getTaoTestTakerGroupIdentifier(),
            [[1], [2], [3]],
            [],
            2
        );

        $this->messageBusMock->expects(self::exactly(1))
            ->method('dispatch')
            ->withConsecutive(
                [self::isInstanceOf(CreateResponsesCommand::class)]
            )
            ->willReturn(new Envelope($command));

        $collection = new ScorableDeliveryExecutionCollection($deliveryExecution);
        $collection->addQtiIdentifier('1');
        $collection->addQtiIdentifier('2');
        $collection->addQtiIdentifier('3');

        $this->subjectManualScoringEngineFlusher->flushResponses($collection);
    }

    private function testFlushResponsesWithLocale(string $scoringEngineName): void
    {
        /** @var DeliveryExecution $deliveryExecution */
        $deliveryExecution = $this->getFixtureByReference(
            DeliveryExecutionFixture::DELIVERY_EXECUTION_REFERENCE_PREFIX . '_1',
            DeliveryExecution::class
        );

        $command = new CreateResponsesCommand(
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getDelivery()->getTaoIdentifier(),
            $deliveryExecution->getTaoIdentifier(),
            $deliveryExecution->getTaoTestTakerIdentifier(),
            $scoringEngineName,
            $deliveryExecution->getTaoTestTakerGroupIdentifier(),
            [[1], [2], [3]],
            [],
            1,
            'locale_1'
        );

        $this->messageBusMock->expects(self::exactly(1))
            ->method('dispatch')
            ->withConsecutive(
                [self::isInstanceOf(CreateResponsesCommand::class)]
            )
            ->willReturn(new Envelope($command));

        $collection = new ScorableDeliveryExecutionCollection($deliveryExecution);
        $collection->addQtiIdentifier('1');
        $collection->addQtiIdentifier('2');
        $collection->addQtiIdentifier('3');

        $this->subjectManualScoringEngineFlusher->flushResponses($collection);
    }
}
