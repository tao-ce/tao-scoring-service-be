<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Xml;

use App\Qti\AssessmentResult\Factory\AssessmentResultComponentFactory;
use App\Qti\AssessmentResult\Xml\AssessmentResultXmlParser;
use App\Qti\AssessmentResult\Xml\AssessmentResultXmlSanitizer;
use League\Flysystem\FilesystemOperator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use qtism\data\results\AssessmentResult;

class AssessmentResultXmlParserTest extends TestCase
{
    /** @var FilesystemOperator|MockObject */
    private $storageMock;

    /** @var AssessmentResultComponentFactory|MockObject */
    private $componentFactory;

    /** @var AssessmentResultXmlSanitizer|MockObject */
    private $xmlSanitizerMock;

    /** @var AssessmentResultXmlParser */
    private $subject;

    protected function setUp(): void
    {
        $this->storageMock = $this->createMock(FilesystemOperator::class);
        $this->componentFactory = $this->createMock(AssessmentResultComponentFactory::class);
        $this->xmlSanitizerMock = $this->createMock(AssessmentResultXmlSanitizer::class);

        $this->subject = new AssessmentResultXmlParser(
            $this->storageMock,
            $this->componentFactory,
            $this->xmlSanitizerMock,
            $this->createMock(LoggerInterface::class)
        );
    }

    public function testItCanParse(): void
    {
        $assessmentResultMock = $this->createMock(AssessmentResult::class);

        $this->storageMock
            ->expects(self::once())
            ->method('read')
            ->with('someAssessmentResultPath')
            ->willReturn('someXmlString');

        $this->xmlSanitizerMock
            ->expects(self::once())
            ->method('sanitize')
            ->with('someXmlString')
            ->willReturn('sanitizedXmlString');

        $this->componentFactory
            ->expects(self::once())
            ->method('createFromXmlString')
            ->willReturn($assessmentResultMock);

        self::assertSame($assessmentResultMock, $this->subject->parse('someAssessmentResultPath'));
    }
}
