<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Factory;

use App\Qti\AssessmentResult\Update\DateStamp\UpdateResultDateStampDeterminer;
use App\Qti\AssessmentResult\Update\Factory\ResultUpdateFactory;
use Carbon\Carbon;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use qtism\common\datatypes\QtiIdentifier;
use qtism\data\results\AssessmentResult;
use qtism\data\results\Context;

class ResultUpdateFactoryTest extends TestCase
{
    /** @var UpdateResultDateStampDeterminer|MockObject */
    private $dateStampDeterminerMock;

    /** @var ResultUpdateFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->dateStampDeterminerMock = $this->createMock(UpdateResultDateStampDeterminer::class);
        $this->subject = new ResultUpdateFactory($this->dateStampDeterminerMock);
    }

    public function testItCreatesUpdateObjectFromAssessmentResult(): void
    {
        $assessmentResult = new AssessmentResult(new Context(new QtiIdentifier('sourcedId')));

        $this->dateStampDeterminerMock
            ->expects(self::once())
            ->method('determineValidUpdateResultDatestamp')
            ->with($assessmentResult)
            ->willReturn(Carbon::now());

        $resultUpdate = $this->subject->createFromAssessmentResult($assessmentResult);
        self::assertEquals('sourcedId', $resultUpdate->getSourcedId());
    }

    public function testItUsesDefaultSourcedIdIfNotSpecified(): void
    {
        $assessmentResult = new AssessmentResult(new Context());

        $this->dateStampDeterminerMock
            ->expects(self::once())
            ->method('determineValidUpdateResultDatestamp')
            ->with($assessmentResult)
            ->willReturn(Carbon::now());

        $resultUpdate = $this->subject->createFromAssessmentResult($assessmentResult);
        self::assertEquals('default-sourced-id', $resultUpdate->getSourcedId());
    }
}
