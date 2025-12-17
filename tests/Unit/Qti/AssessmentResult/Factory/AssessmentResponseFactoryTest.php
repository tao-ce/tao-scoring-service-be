<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Factory;

use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentResult\Component\AssessmentResultComponentNavigator;
use App\Qti\AssessmentResult\Factory\AssessmentResponseFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use qtism\data\results\ItemResult;
use qtism\data\results\ResultResponseVariable;

final class AssessmentResponseFactoryTest extends TestCase
{
    /** @var AssessmentResultComponentNavigator|MockObject */
    private MockObject $assessmentResultComponentNavigatorMock;

    private AssessmentResponseFactory $assessmentResponseFactory;

    protected function setUp(): void
    {
        $this->assessmentResultComponentNavigatorMock = $this->createMock(AssessmentResultComponentNavigator::class);
        $this->assessmentResponseFactory = new AssessmentResponseFactory($this->assessmentResultComponentNavigatorMock);
    }

    public function testCreateFromItemResult(): void
    {
        $itemResultMock = $this->createMock(ItemResult::class);

        $resultResponseVariableMock = $this->createMock(ResultResponseVariable::class);

        $this->assessmentResultComponentNavigatorMock
            ->expects(self::once())
            ->method('findAllItemResultResponseVariables')
            ->with($itemResultMock)
            ->willReturn([
                'FOO' => $resultResponseVariableMock,
                'BAR' => $resultResponseVariableMock,
                'BAZ' => $resultResponseVariableMock
            ]);

        $this->assessmentResultComponentNavigatorMock
            ->expects(self::exactly(3))
            ->method('getResponseVariableStringValue')
            ->willReturn('response');

        self::assertCount(3, $this->assessmentResponseFactory->createFromItemResult($itemResultMock));
    }

    public function testCreateResponseEncode(): void
    {
        $assessmentResponse = $this->assessmentResponseFactory->createFileResponse(
            'IDENTIFIER',
            'file.pdf',
            'text/plain',
            'file_path'
        );

        self::assertSame('IDENTIFIER', $assessmentResponse->getIdentifier());
        self::assertSame('file.pdf,text/plain,bucket_path,file_path', $assessmentResponse->getResponse());
    }

    public function testCreateResponseEncodeWithoutFileName(): void
    {
        $assessmentResponse = $this->assessmentResponseFactory->createResponseEncode(
            'IDENTIFIER',
            'text/plain',
            'RESPONSE'
        );

        self::assertSame('IDENTIFIER', $assessmentResponse->getIdentifier());
        self::assertSame('text/plain,base64,UkVTUE9OU0U=', $assessmentResponse->getResponse());
    }
}
