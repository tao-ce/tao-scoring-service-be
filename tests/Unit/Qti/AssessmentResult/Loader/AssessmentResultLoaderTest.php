<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Loader;

use App\Qti\AssessmentResult\AssessmentResultInterface;
use App\Qti\AssessmentResult\Factory\AssessmentResultFactoryInterface;
use App\Qti\AssessmentResult\Loader\AssessmentResultLoader;
use League\Flysystem\FilesystemOperator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AssessmentResultLoaderTest extends TestCase
{
    /** @var FilesystemOperator|MockObject */
    private $storageMock;

    /** @var AssessmentResultFactoryInterface|MockObject */
    private $assessmentResultFactoryMock;

    /** @var AssessmentResultLoader */
    private $subject;

    protected function setUp(): void
    {
        $this->storageMock = $this->createMock(FilesystemOperator::class);
        $this->assessmentResultFactoryMock = $this->createMock(AssessmentResultFactoryInterface::class);

        $this->subject = new AssessmentResultLoader(
            $this->storageMock,
            $this->assessmentResultFactoryMock
        );
    }

    public function testLoadFromAssessmentResultPath(): void
    {
        $this->storageMock
            ->expects(self::once())
            ->method('read')
            ->with($path = 'foo/bar/baz.xml')
            ->willReturn($content = 'xmlContent');

        $assessmentResultStub = $this->createStub(AssessmentResultInterface::class);

        $this->assessmentResultFactoryMock
            ->expects(self::once())
            ->method('createFromXmlString')
            ->with($content)
            ->willReturn($assessmentResultStub);

        $this->subject->loadFromAssessmentResultPath($path);
    }
}
