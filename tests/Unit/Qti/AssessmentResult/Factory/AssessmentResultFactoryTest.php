<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Factory;

use App\Qti\AssessmentResult\AssessmentItemResponse;
use App\Qti\AssessmentResult\Factory\AssessmentItemResponseFactory;
use qtism\data\results\AssessmentResult;
use App\Qti\AssessmentResult\Factory\AssessmentResultComponentFactoryInterface;
use App\Qti\AssessmentResult\Factory\AssessmentResultFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use qtism\data\results\ItemResult;
use qtism\data\results\ItemResultCollection;

final class AssessmentResultFactoryTest extends TestCase
{
    /** @var AssessmentResultComponentFactoryInterface|MockObject */
    private MockObject $assessmentResultComponentFactoryMock;

    /** @var AssessmentItemResponseFactory|MockObject  */
    private MockObject $assessmentItemResponseFactoryMock;

    private AssessmentResultFactory $assessmentResultFactory;

    protected function setUp(): void
    {
        $this->assessmentResultComponentFactoryMock = $this->createMock(AssessmentResultComponentFactoryInterface::class);
        $this->assessmentItemResponseFactoryMock = $this->createMock(AssessmentItemResponseFactory::class);

        $this->assessmentResultFactory = new AssessmentResultFactory(
            $this->assessmentResultComponentFactoryMock,
            $this->assessmentItemResponseFactoryMock
        );
    }

    public function testCreateFromXmlString(): void
    {
        $itemResultMock = $this->createMock(ItemResult::class);

        $qtiAssessmentResultMock = $this->createMock(AssessmentResult::class);
        $qtiAssessmentResultMock
            ->method('getItemResults')
            ->willReturn(new ItemResultCollection([$itemResultMock]));

        $this->assessmentResultComponentFactoryMock
            ->expects(self::once())
            ->method('createFromXmlString')
            ->with('xmlContent')
            ->willReturn($qtiAssessmentResultMock);

        $itemResponseMock = $this->createMock(AssessmentItemResponse::class);
        $itemResponseMock
            ->expects(self::once())
            ->method('getIdentifier')
            ->willReturn('IDENTIFIER');

        $this->assessmentItemResponseFactoryMock
            ->expects(self::once())
            ->method('createFromItemResult')
            ->with($itemResultMock)
            ->willReturn($itemResponseMock);

        $assessmentResult = $this->assessmentResultFactory->createFromXmlString('xmlContent');

        self::assertSame($qtiAssessmentResultMock, $assessmentResult->getResult());
        self::assertSame(['IDENTIFIER' => $itemResponseMock], $assessmentResult->getResponses()->getItemResponses());
    }
}
