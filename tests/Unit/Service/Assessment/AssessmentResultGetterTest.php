<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Assessment;

use App\Domain\Exception\AssessmentResultGetterException;
use App\Qti\AssessmentResult\AssessmentResultInterface;
use App\Qti\AssessmentResult\Loader\AssessmentResultLoaderInterface;
use App\Service\Assessment\AssessmentResultGetter;
use Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class AssessmentResultGetterTest extends TestCase
{
    /** @var AssessmentResultLoaderInterface|MockObject */
    private MockObject $assessmentResultLoaderMock;

    /** @var LoggerInterface|MockObject */
    private MockObject $loggerMock;

    private AssessmentResultGetter $assessmentResultGetter;

    protected function setUp(): void
    {
        $this->assessmentResultLoaderMock = $this->createMock(AssessmentResultLoaderInterface::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->assessmentResultGetter = new AssessmentResultGetter(
            $this->assessmentResultLoaderMock,
            $this->loggerMock
        );
    }

    public function testGetResponsesAndThrowException(): void
    {
        $this->expectException(AssessmentResultGetterException::class);

        $this->assessmentResultLoaderMock
            ->expects(self::once())
            ->method('loadFromAssessmentResultPath')
            ->with('/')
            ->willThrowException(new Exception('Error'));

        $this->loggerMock
            ->expects(self::once())
            ->method('error')
            ->with('[T:TENANT_ID] Error during loading Assessment Result XML from path `/`: Error');

        $this->assessmentResultGetter->getResults('TENANT_ID', '/');
    }

    public function testGetResults(): void
    {
        $assessmentResultMock = $this->createMock(AssessmentResultInterface::class);

        $this->assessmentResultLoaderMock
            ->expects(self::once())
            ->method('loadFromAssessmentResultPath')
            ->with('/')
            ->willReturn($assessmentResultMock);

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with('[T:TENANT_ID] Results have been extracted from path `/`');

        self::assertSame(
            $assessmentResultMock,
            $this->assessmentResultGetter->getResults('TENANT_ID', '/')
        );
    }
}
