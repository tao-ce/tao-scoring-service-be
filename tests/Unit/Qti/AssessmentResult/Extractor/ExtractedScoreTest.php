<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Extractor;

use App\Qti\AssessmentResult\Extractor\ExtractedScore;
use PHPUnit\Framework\TestCase;

class ExtractedScoreTest extends TestCase
{
    private ExtractedScore $subject;

    protected function setUp(): void
    {
        $this->subject = new ExtractedScore();
    }

    public function testAddScore(): void
    {
        self::assertSame(.0, $this->subject->getScore());
        $this->subject->addScore(1.0);
        $this->subject->addScore(1.0);
        self::assertSame(2.0, $this->subject->getScore());
    }

    public function testAddMaxScore(): void
    {
        self::assertSame(.0, $this->subject->getMaxScore());
        $this->subject->addMaxScore(1.0);
        $this->subject->addMaxScore(1.0);
        self::assertSame(2.0, $this->subject->getMaxScore());
    }
}
