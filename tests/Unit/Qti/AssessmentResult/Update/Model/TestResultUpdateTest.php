<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Model;

use App\Qti\AssessmentResult\Update\Model\OutcomeVariableUpdate;
use App\Qti\AssessmentResult\Update\Model\TestResultUpdate;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class TestResultUpdateTest extends TestCase
{
    public function testItCanBeCreated(): void
    {
        Carbon::setTestNow(Carbon::now());

        $identifier = 'identifier';
        $datestamp = Carbon::now()->addHour();
        $outcomeVariableUpdateMock = $this->createMock(OutcomeVariableUpdate::class);

        $subject = new TestResultUpdate($identifier);

        self::assertEquals(Carbon::now(), $subject->getDatestamp());
        $subject->setDatestamp($datestamp);
        self::assertEquals($datestamp, $subject->getDatestamp());

        self::assertSame($identifier, $subject->getIdentifier());

        self::assertSame([], $subject->getOutcomeVariables());
        $subject->addOutcomeVariable($outcomeVariableUpdateMock);
        self::assertSame([$outcomeVariableUpdateMock], $subject->getOutcomeVariables());
    }
}
