<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentTest\Collection;

use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Collection\AssessmentTestCollection;
use App\Qti\AssessmentTest\Exception\AssessmentTestCollectionException;
use PHPUnit\Framework\TestCase;

final class AssessmentTestCollectionTest extends TestCase
{
    private const LOCALE_1 = 'locale_1';
    private const LOCALE_2 = 'locale_2';
    private const DEFAULT_KEY = 'default';
    private AssessmentTestCollection $subject;

    protected function setUp(): void
    {
        $this->subject = new AssessmentTestCollection();
    }

    public function testAddTest(): void
    {
        $assessmentTestMock = $this->createMock(AssessmentTestInterface::class);

        $this->subject->addTest($assessmentTestMock, self::LOCALE_1);
        $this->subject->addTest($assessmentTestMock, self::LOCALE_2);


        self::assertSame(
            [self::LOCALE_1 => $assessmentTestMock, self::LOCALE_2 => $assessmentTestMock],
            $this->subject->getTests()
        );
    }

    public function testAddGetDefaultTest(): void
    {
        $assessmentTestMock = $this->createMock(AssessmentTestInterface::class);

        $this->subject->addDefaultTest($assessmentTestMock);

        self::assertSame(
            [self::DEFAULT_KEY => $assessmentTestMock],
            $this->subject->getTests()
        );

        self::assertSame($assessmentTestMock, $this->subject->getDefaultTest());
    }

    public function testGetDefaultTestFailsOnNoDefault(): void
    {
        $assessmentTestMock = $this->createMock(AssessmentTestInterface::class);

        $this->subject->addTest($assessmentTestMock, self::LOCALE_1);

        self::assertSame(
            [self::LOCALE_1 => $assessmentTestMock],
            $this->subject->getTests()
        );

        $this->expectException(AssessmentTestCollectionException::class);

        $this->subject->getDefaultTest();
    }

    public function testAddMixesTests(): void
    {
        $assessmentTestMock = $this->createMock(AssessmentTestInterface::class);

        $this->subject->addDefaultTest($assessmentTestMock);
        $this->subject->addTest($assessmentTestMock, self::LOCALE_1);
        $this->subject->addTest($assessmentTestMock, self::LOCALE_2);

        self::assertSame(
            [self::DEFAULT_KEY => $assessmentTestMock, self::LOCALE_1 => $assessmentTestMock, self::LOCALE_2 => $assessmentTestMock],
            $this->subject->getTests()
        );
        self::assertSame($assessmentTestMock, $this->subject->getDefaultTest());
    }

    public function testCount(): void
    {
        $assessmentTestMock = $this->createMock(AssessmentTestInterface::class);

        $this->subject->addDefaultTest($assessmentTestMock);
        $this->subject->addTest($assessmentTestMock, self::LOCALE_1);
        $this->subject->addTest($assessmentTestMock, self::LOCALE_2);

        self::assertSame(3, $this->subject->count());
    }
}
