<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Flusher;

use App\Scoring\Engine\ScoringEngineInterface;
use App\Scoring\Flusher\ScoringEnginesFlusher;
use App\Scoring\Registry\ScoringEngineRegistry;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ScoringEnginesFlusherTest extends TestCase
{
    private ScoringEngineRegistry|MockObject $scoringEngineRegistryMock;
    private ScoringEngineInterface|MockObject $scoringEngineMock;
    private ScoringEnginesFlusher $subject;
    
    protected function setUp(): void
    {
        $this->scoringEngineMock = $this->createMock(ScoringEngineInterface::class);
        $this->scoringEngineMock
            ->method('getName')
            ->willReturn('manual');
        
        $this->scoringEngineRegistryMock = $this->createMock(ScoringEngineRegistry::class);
        $this->scoringEngineRegistryMock
            ->method('getAvailableScoringEngines')
            ->willReturn([$this->scoringEngineMock->getName() => $this->scoringEngineMock]);
        
        $this->subject = new ScoringEnginesFlusher($this->scoringEngineRegistryMock);
    }
    
    public function testflushDeliveries()
    {
        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getAvailableScoringEngines')
        ;
        
        $this->scoringEngineMock
            ->expects(self::once())
            ->method('flushDeliveries');
        
        $this->subject->flushDeliveries();
    }
    
    public function testflushResponses()
    {
        $this->scoringEngineRegistryMock
            ->expects(self::once())
            ->method('getAvailableScoringEngines');
    
        $this->scoringEngineMock
            ->expects(self::once())
            ->method('flushResponses');
    
        $this->subject->flushResponses();
    }
}
