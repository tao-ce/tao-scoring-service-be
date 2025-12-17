<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Factory;

use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentResult\Factory\AssessmentItemResponseFactory;
use App\Qti\AssessmentResult\Factory\AssessmentResponseFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use qtism\common\datatypes\QtiIdentifier;
use qtism\data\results\ItemResult;

final class AssessmentItemResponseFactoryTest extends TestCase
{
    /** @var AssessmentResponseFactory|MockObject */
    private $assessmentResponseFactoryMock;

    /** @var AssessmentItemResponseFactory */
    private $assessmentItemResponseFactory;

    protected function setUp(): void
    {
        $this->assessmentResponseFactoryMock = $this->createMock(AssessmentResponseFactory::class);
        $this->assessmentItemResponseFactory = new AssessmentItemResponseFactory($this->assessmentResponseFactoryMock);
    }

    public function testCreateFrom(): void
    {
        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);
        $assessmentResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $assessmentItemResponse = $this->assessmentItemResponseFactory->createFrom(
            'IDENTIFIER',
            [$assessmentResponseMock]
        );

        self::assertSame('IDENTIFIER', $assessmentItemResponse->getIdentifier());
        self::assertSame(['IDENTIFIER' => $assessmentResponseMock], $assessmentItemResponse->getResponses()->getResponses());
    }

    public function testCreateFromItemResult(): void
    {
        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);
        $assessmentResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $this->assessmentResponseFactoryMock
            ->expects(self::once())
            ->method('createFromItemResult')
            ->willReturn([$assessmentResponseMock]);

        $qtiIdentifierMock = $this->createMock(QtiIdentifier::class);
        $qtiIdentifierMock->method('getValue')->willReturn('IDENTIFIER');

        $itemResultMock = $this->createMock(ItemResult::class);
        $itemResultMock->method('getIdentifier')->willReturn($qtiIdentifierMock);

        $assessmentItemResponse = $this->assessmentItemResponseFactory->createFromItemResult($itemResultMock);

        self::assertSame('IDENTIFIER', $assessmentItemResponse->getIdentifier());
        self::assertSame(['IDENTIFIER' => $assessmentResponseMock], $assessmentItemResponse->getResponses()->getResponses());
    }
}
