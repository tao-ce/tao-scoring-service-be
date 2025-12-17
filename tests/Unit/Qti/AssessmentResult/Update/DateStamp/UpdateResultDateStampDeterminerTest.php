<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\DateStamp;

use App\Qti\AssessmentResult\Update\DateStamp\UpdateResultDateStampDeterminer;
use Carbon\Carbon;
use DateTime;
use PHPUnit\Framework\TestCase;
use qtism\common\datatypes\QtiIdentifier;
use qtism\data\results\AssessmentResult;
use qtism\data\results\Context;
use qtism\data\results\ItemResult;
use qtism\data\results\ItemResultCollection;
use qtism\data\results\SessionStatus;
use qtism\data\results\TestResult;

class UpdateResultDateStampDeterminerTest extends TestCase
{
    /** @var UpdateResultDateStampDeterminer */
    private $subject;

    protected function setUp(): void
    {
        Carbon::setTestNow(Carbon::now());

        $this->subject = new UpdateResultDateStampDeterminer();
    }

    public function testItReturnsCurrentTimestampIfItLatest(): void
    {
        $oneMinuteBefore = Carbon::now()->subMinute();
        $assessmentResult = $this->createAssessmentResult($oneMinuteBefore);
        $datestamp = $this->subject->determineValidUpdateResultDatestamp($assessmentResult);

        self::assertEquals(Carbon::getTestNow()->addMinute(), $datestamp);
    }

    public function testItReturnsTestResultTimestampIfItLatest(): void
    {
        $oneHourLater = Carbon::now()->addHour();
        $assessmentResult = $this->createAssessmentResult($oneHourLater);
        $datestamp = $this->subject->determineValidUpdateResultDatestamp($assessmentResult);

        self::assertEquals($oneHourLater->addMinute(), $datestamp);
    }

    public function testItReturnsItemResultTimestampOfLatestItemResult(): void
    {
        $oneHourLater = Carbon::now()->addHour();
        $twoHoursLater = Carbon::now()->addHours(2);
        $threeHoursLater = Carbon::now()->addHours(3);

        $assessmentResult = $this->createAssessmentResult($oneHourLater);
        $assessmentResult->getItemResults()->attach($this->createItemResult($twoHoursLater));
        $assessmentResult->getItemResults()->attach($this->createItemResult($threeHoursLater));

        $datestamp = $this->subject->determineValidUpdateResultDatestamp($assessmentResult);

        self::assertEquals($threeHoursLater->addMinute(), $datestamp);
    }

    private function createAssessmentResult(DateTime $testResultDatestamp): AssessmentResult
    {
        $assessmentResult = new AssessmentResult(new Context());
        $olderTestResult = new TestResult(new QtiIdentifier('test-result'), $testResultDatestamp);
        $assessmentResult->setTestResult($olderTestResult);

        $assessmentResult->setItemResults(new ItemResultCollection());

        return $assessmentResult;
    }

    private function createItemResult(DateTime $itemResultDatestamp): ItemResult
    {
        return new ItemResult(new QtiIdentifier('item-result'), $itemResultDatestamp, SessionStatus::STATUS_FINAL);
    }
}
