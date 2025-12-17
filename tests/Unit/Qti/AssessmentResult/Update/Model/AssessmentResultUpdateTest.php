<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Model;

use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Update\Model\ItemResultUpdate;
use App\Qti\AssessmentResult\Update\Model\TestResultUpdate;
use Carbon\Carbon;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AssessmentResultUpdateTest extends TestCase
{
    public function testItCanBeCreated(): void
    {
        $sourcedId = 'context-id';
        $dateTime = Carbon::now();
        $testResult = $this->createMock(TestResultUpdate::class);
        $itemResult = $this->createMock(ItemResultUpdate::class);

        $subject = new AssessmentResultUpdate($sourcedId, $dateTime);
        self::assertSame($sourcedId, $subject->getSourcedId());
        self::assertSame([], $subject->getScorersIds());

        self::assertNull($subject->getTestResult());
        $subject->setTestResult($testResult);
        self::assertSame($testResult, $subject->getTestResult());

        self::assertSame([], $subject->getItemResults());
        $subject->addItemResult($itemResult);
        self::assertSame([$itemResult], $subject->getItemResults());
    }

    public function testExceptionIsThrownIfSourcedIdIsEmpty(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Source ID cannot be empty');

        new AssessmentResultUpdate('', Carbon::now());
    }
}
