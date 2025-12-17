<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Model;

use App\Qti\AssessmentResult\Update\Model\ItemResultUpdate;
use App\Qti\AssessmentResult\Update\Model\OutcomeVariableUpdate;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class ItemResultUpdateTest extends TestCase
{
    const PARAM_IDENTIFIER = 'identifier';
    const PARAM_SCORER_ID = 'scorerId_1';

    public function testItCanBeCreated(): void
    {
        Carbon::setTestNow(Carbon::now());

        $datestamp = Carbon::now()->addHour();
        $outcomeVariableUpdateMock = $this->createMock(OutcomeVariableUpdate::class);

        $subject = new ItemResultUpdate(self::PARAM_IDENTIFIER, self::PARAM_SCORER_ID);

        self::assertEquals(Carbon::now(), $subject->getDatestamp());
        $subject->setDatestamp($datestamp);
        self::assertEquals($datestamp, $subject->getDatestamp());

        self::assertSame(self::PARAM_IDENTIFIER, $subject->getIdentifier());
        self::assertSame('final', $subject->getSessionStatus());
        self::assertSame(self::PARAM_SCORER_ID, $subject->getScorerId());

        self::assertCount(1, $subject->getOutcomeVariables());

        $scoreStatusVariable = $subject->getOutcomeVariables()[0];
        self::assertSame('scoreStatus', $scoreStatusVariable->getIdentifier());
        self::assertSame('scored', $scoreStatusVariable->getValue());
        self::assertSame('string', $scoreStatusVariable->getBaseType());

        $subject->addOutcomeVariable($outcomeVariableUpdateMock);

        self::assertCount(2, $subject->getOutcomeVariables());
        self::assertSame($outcomeVariableUpdateMock, $subject->getOutcomeVariables()[1]);
    }

    public function testItCanBeCreatedWithoutScorerId(): void
    {
        Carbon::setTestNow(Carbon::now());

        $datestamp = Carbon::now()->addHour();
        $outcomeVariableUpdateMock = $this->createMock(OutcomeVariableUpdate::class);

        $subject = new ItemResultUpdate(self::PARAM_IDENTIFIER, null);

        self::assertEquals(Carbon::now(), $subject->getDatestamp());
        $subject->setDatestamp($datestamp);
        self::assertEquals($datestamp, $subject->getDatestamp());

        self::assertSame(self::PARAM_IDENTIFIER, $subject->getIdentifier());
        self::assertSame('final', $subject->getSessionStatus());
        self::assertSame('', $subject->getScorerId());

        self::assertCount(1, $subject->getOutcomeVariables());

        $scoreStatusVariable = $subject->getOutcomeVariables()[0];
        self::assertSame('scoreStatus', $scoreStatusVariable->getIdentifier());
        self::assertSame('scored', $scoreStatusVariable->getValue());
        self::assertSame('string', $scoreStatusVariable->getBaseType());

        $subject->addOutcomeVariable($outcomeVariableUpdateMock);

        self::assertCount(2, $subject->getOutcomeVariables());
        self::assertSame($outcomeVariableUpdateMock, $subject->getOutcomeVariables()[1]);
    }
}
