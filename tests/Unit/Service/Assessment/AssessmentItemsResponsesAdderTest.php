<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Assessment;

use App\Qti\AssessmentResult\AssessmentItemResponse;
use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentResult\Collection\AssessmentItemResponseCollection;
use App\Qti\AssessmentResult\Collection\AssessmentResponseCollection;
use App\Qti\AssessmentResult\Factory\AssessmentItemResponseFactory;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;
use App\Service\Assessment\AssessmentItemResponseValidator;
use App\Service\Assessment\AssessmentItemsResponsesAdder;
use App\Service\Assessment\AssessmentResponseCreator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class AssessmentItemsResponsesAdderTest extends TestCase
{
    /** @var AssessmentItemResponseFactory|MockObject */
    private MockObject $assessmentItemResponseFactoryMock;

    /** @var AssessmentResponseCreator|MockObject */
    private MockObject $assessmentResponseCreatorMock;

    /** @var AssessmentItemResponseValidator|MockObject */
    private MockObject $assessmentItemResponseValidatorMock;

    private AssessmentItemsResponsesAdder $assessmentItemsResponsesAdder;

    protected function setUp(): void
    {
        $this->assessmentItemResponseFactoryMock = $this->createMock(AssessmentItemResponseFactory::class);
        $this->assessmentItemResponseValidatorMock = $this->createMock(AssessmentItemResponseValidator::class);
        $this->assessmentResponseCreatorMock = $this->createMock(AssessmentResponseCreator::class);

        $this->assessmentItemsResponsesAdder = new AssessmentItemsResponsesAdder(
            $this->assessmentItemResponseFactoryMock,
            $this->assessmentItemResponseValidatorMock,
            $this->assessmentResponseCreatorMock
        );
    }

    public function testAddResponsesToItem(): void
    {
        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);
        $assessmentResponseMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $assessmentResponseCollectionMock = $this->createMock(AssessmentResponseCollection::class);
        $assessmentResponseCollectionMock
            ->expects(self::once())
            ->method('getResponses')
            ->willReturn([$assessmentResponseMock]);

        $assessmentItemResponseFirstMock = $this->createMock(AssessmentItemResponse::class);
        $assessmentItemResponseFirstMock->method('getIdentifier')->willReturn('FIRST-IDENTIFIER');
        $assessmentItemResponseFirstMock
            ->expects(self::once())
            ->method('getResponses')
            ->willReturn($assessmentResponseCollectionMock);

        $assessmentItemResponseSecondMock = $this->createMock(AssessmentItemResponse::class);
        $assessmentItemResponseSecondMock->method('getIdentifier')->willReturn('SECOND-IDENTIFIER');

        $assessmentItemResponseCollectionMock = $this->createMock(AssessmentItemResponseCollection::class);
        $assessmentItemResponseCollectionMock
            ->method('getByIdentifier')
            ->willReturnMap([
                ['FIRST', $assessmentItemResponseFirstMock],
                ['SECOND', $assessmentItemResponseSecondMock],
            ]);

        $assessmentItemFirstMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemFirstMock->method('getIdentifier')->willReturn('FIRST');

        $assessmentItemSecondMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemSecondMock->method('getIdentifier')->willReturn('SECOND');

        $assessmentItemCollectionMock = $this->createMock(AssessmentItemCollection::class);
        $assessmentItemCollectionMock
            ->expects(self::once())
            ->method('getItems')
            ->willReturn([$assessmentItemFirstMock, $assessmentItemSecondMock]);

        $this->assessmentResponseCreatorMock
            ->method('createResponseFrom')
            ->with($assessmentItemFirstMock, $assessmentResponseMock);

        $this->assessmentItemResponseValidatorMock->method('validate')->willReturn(true);

        $this->assessmentItemResponseFactoryMock
            ->method('createFrom')
            ->withConsecutive(
                ['FIRST-IDENTIFIER', [$assessmentResponseMock]],
                ['SECOND-IDENTIFIER', []]
            )
            ->willReturnOnConsecutiveCalls(
                $assessmentItemResponseFirstMock,
                $assessmentItemResponseSecondMock
            );

        $assessmentItemResponseCollection = $this->assessmentItemsResponsesAdder->addResponsesToItems(
            $assessmentItemResponseCollectionMock,
            $assessmentItemCollectionMock
        );

        self::assertNotSame($assessmentItemResponseCollection, $assessmentItemResponseCollectionMock);
    }
}
