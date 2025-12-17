<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Scoring\Flusher;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Scoring\Engine\HblScoringEngine;
use App\Scoring\Engine\ManualScoringEngine;
use App\Scoring\Flusher\ScoringEnginesFlusher;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Tests\Fixtures\DeliveryExecutionFixture;
use App\Tests\Fixtures\ScorableItemFixture;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\LoggerTestingTrait;
use Monolog\Logger;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ScoringEnginesFlusherTest extends KernelTestCase
{
    use LoggerTestingTrait;
    use DatabaseTestingTrait;

    private ScoringEngineRegistry|MockObject $scoringEngineRegistry;
    private HblScoringEngine|MockObject $hblScoringEngine;
    private ManualScoringEngine|MockObject $manualScoringEngine;
    
    private ScoringEnginesFlusher $scoringEnginesFlusher;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());
        $this->setUpTestLogHandler();

        $this->addFixture(self::getContainer()->get(DeliveryExecutionFixture::class));
        $this->addFixture(self::getContainer()->get(ScorableItemFixture::class));
        $this->executeFixtures();
        
        $this->scoringEngineRegistry = $this->createMock(ScoringEngineRegistry::class);
        $this->hblScoringEngine = $this->createMock(HblScoringEngine::class);
        $this->manualScoringEngine = $this->createMock(ManualScoringEngine::class);
        
        $this->scoringEnginesFlusher = new ScoringEnginesFlusher($this->scoringEngineRegistry);
    }

    public function testFlushManualResponses(): void
    {
        $this->scoringEngineRegistry
            ->expects(self::once())
            ->method('getAvailableScoringEngines')
            ->willReturn([$this->manualScoringEngine])
        ;
        
        $this->manualScoringEngine
            ->expects(self::once())
            ->method('flushResponses');
            
        /** @var DeliveryExecution $deliveryExecution */
        $deliveryExecution = $this->getFixtureByReference('deliveryExecution_1', DeliveryExecution::class);

        /** @var ScorableItem $scorableItem */
        foreach ($deliveryExecution->getScorableItems() as $scorableItem) {
            $this->scoreItem($deliveryExecution, $scorableItem);
        }

        $this->scoringEnginesFlusher->flushResponses();
    }

    public function testFlushHblResponses(): void
    {
        $this->scoringEngineRegistry
            ->expects(self::once())
            ->method('getAvailableScoringEngines')
            ->willReturn([$this->hblScoringEngine])
        ;
    
        $this->hblScoringEngine
            ->expects(self::once())
            ->method('flushResponses');
        
        /** @var DeliveryExecution $deliveryExecution */
        $deliveryExecution = $this->getFixtureByReference('deliveryExecution_1', DeliveryExecution::class);

        /** @var ScorableItem $scorableItem */
        foreach ($deliveryExecution->getScorableItems() as $scorableItem) {
            $this->scoreItem($deliveryExecution, $scorableItem, false, true);
        }

        $this->scoringEnginesFlusher->flushResponses();
    }

    public function testFlushManualAndHblResponses(): void
    {
        $this->scoringEngineRegistry
            ->expects(self::once())
            ->method('getAvailableScoringEngines')
            ->willReturn([$this->manualScoringEngine, $this->hblScoringEngine])
        ;
    
        $this->manualScoringEngine
            ->expects(self::once())
            ->method('flushResponses');
    
        $this->hblScoringEngine
            ->expects(self::once())
            ->method('flushResponses');
        
        /** @var DeliveryExecution $manualDeliveryExecution */
        $manualDeliveryExecution = $this->getFixtureByReference('deliveryExecution_1', DeliveryExecution::class);

        /** @var DeliveryExecution $hblDeliveryExecution */
        $hblDeliveryExecution = $this->getFixtureByReference('deliveryExecution_2', DeliveryExecution::class);

        /** @var ScorableItem $scorableItem */
        foreach ($manualDeliveryExecution->getScorableItems() as $scorableItem) {
            $this->scoreItem($manualDeliveryExecution, $scorableItem);
        }

        /** @var ScorableItem $scorableItem */
        foreach ($hblDeliveryExecution->getScorableItems() as $scorableItem) {
            $this->scoreItem($hblDeliveryExecution, $scorableItem, false, true);
        }

        $this->scoringEnginesFlusher->flushResponses();
    }

    private function scoreItem(
        DeliveryExecution $deliveryExecution,
        ScorableItem $scorableItem,
        bool $isHumanScored = true,
        bool $hasComponentByIdentifier = false
    ): void {
        $scorableItem->setResponse(['RESPONSE' => 'test']);

        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemMock->method('getIdentifier')->willReturn($scorableItem->getQtiIdentifier());
        $assessmentItemMock->method('getResponseIdentifiers')->willReturn(['RESPONSE']);
        $assessmentItemMock->method('isHumanScored')->willReturn($isHumanScored);
        $assessmentItemMock->method('hasComponentByIdentifier')->willReturn($hasComponentByIdentifier);

        $scoringEngine = $this->scoringEngineRegistry->getScoringEngineForItem($assessmentItemMock);
        $scoringEngine->score($deliveryExecution, $assessmentItemMock, $scorableItem);
    }
}
