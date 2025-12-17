<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Assessment;

use App\Domain\Exception\AssessmentItemGetterException;
use App\Domain\Exception\AssessmentResultGetterException;
use App\Qti\AssessmentResult\AssessmentResultInterface;
use App\Qti\AssessmentResult\Collection\AssessmentItemResponseCollection;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;
use App\Qti\AssessmentTest\Loader\AssessmentTestLoaderInterface;
use App\Service\Assessment\AssessmentItemsFilter;
use App\Service\Assessment\AssessmentItemsGetter;
use App\Service\Assessment\AssessmentItemsResponsesAdder;
use App\Service\Assessment\AssessmentResultGetter;
use Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use qtism\common\collections\IdentifierCollection;
use qtism\data\ExtendedAssessmentItemRef;

final class AssessmentItemsGetterTest extends TestCase
{
    private AssessmentTestLoaderInterface|MockObject $assessmentTestLoaderMock;
    
    private AssessmentResultGetter|MockObject $assessmentResultGetterMock;
    private AssessmentItemsFilter|MockObject $assessmentItemsFilterMock;
    private AssessmentItemsResponsesAdder|MockObject $assessmentItemsResponsesAdderMock;
    private LoggerInterface|MockObject $loggerMock;
    private AssessmentItemInterface|MockObject $assessmentItemMock;
    private AssessmentTestInterface|MockObject $assessmentTestMock;
    private AssessmentItemCollection|MockObject $assessmentItemCollectionMock;

    private AssessmentItemsGetter $subject;

    protected function setUp(): void
    {
        $this->assessmentTestLoaderMock = $this->createMock(AssessmentTestLoaderInterface::class);
        $this->assessmentResultGetterMock = $this->createMock(AssessmentResultGetter::class);
        $this->assessmentItemsFilterMock = $this->createMock(AssessmentItemsFilter::class);
        $this->assessmentItemsResponsesAdderMock = $this->createMock(AssessmentItemsResponsesAdder::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $this->assessmentTestMock = $this->createMock(AssessmentTestInterface::class);
        $this->assessmentItemCollectionMock = $this->createMock(AssessmentItemCollection::class);

        $this->subject = new AssessmentItemsGetter(
            $this->assessmentTestLoaderMock,
            $this->assessmentResultGetterMock,
            $this->assessmentItemsFilterMock,
            $this->assessmentItemsResponsesAdderMock,
            $this->loggerMock
        );
    }

    public function testGetItems(): void
    {
        $items = [
            $this->assessmentItemMock,
            $this->assessmentItemMock,
            $this->assessmentItemMock
        ];

        $this->assessmentItemCollectionMock
            ->expects(self::once())
            ->method('getItems')
            ->willReturn($items);

        $this->assessmentItemCollectionMock
            ->expects(self::once())
            ->method('count')
            ->willReturn(3);

        $this->assessmentTestLoaderMock
            ->expects(self::once())
            ->method('loadByDeliveryIdAndLocale')
            ->with('TAO_DELIVERY_ID', null)
            ->willReturn($this->assessmentTestMock);

        $assessmentItemResponseCollectionMock = $this->createMock(AssessmentItemResponseCollection::class);

        $assessmentResultMock = $this->createMock(AssessmentResultInterface::class);
        $assessmentResultMock
            ->method('getResponses')
            ->willReturn($assessmentItemResponseCollectionMock);

        $this->assessmentResultGetterMock
            ->expects(self::once())
            ->method('getResults')
            ->with('TENANT_ID', '/')
            ->willReturn($assessmentResultMock);

        $this->assessmentItemsFilterMock
            ->expects(self::once())
            ->method('filterFromTest')
            ->with($this->assessmentTestMock)
            ->willReturn($this->assessmentItemCollectionMock);

        $this->assessmentItemsResponsesAdderMock
            ->expects(self::once())
            ->method('addResponsesToItems')
            ->willReturn($this->assessmentItemCollectionMock);

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with(
                '[T:TENANT_ID] 3 items for external scoring have been extracted from delivery `TAO_DELIVERY_ID`',
                []
            );

        $itemsFromEvent =
            $this->subject->getScorableItems(
                'TAO_DELIVERY_ID',
                'TENANT_ID',
                '/',
                null
            );

        self::assertSame($items, $itemsFromEvent->getItems());
    }

    public function testGetItemsAndThrowException(): void
    {
        $this->expectException(AssessmentItemGetterException::class);
        $this->expectExceptionMessage('Unable to get items with tenant `TENANT_ID` and delivery `TAO_DELIVERY_ID`');

        $this->assessmentTestLoaderMock
            ->expects(self::once())
            ->method('loadByDeliveryIdAndLocale')
            ->with('TAO_DELIVERY_ID', null)
            ->willThrowException(new Exception('Error'));

        $this->loggerMock
            ->expects(self::once())
            ->method('error')
            ->with('[T:TENANT_ID] Error during loading QTI test of delivery `TAO_DELIVERY_ID`: Error', []);

        $this->subject
            ->getScorableItems(
                'TAO_DELIVERY_ID',
                'TENANT_ID',
                '/',
                null
            );
    }

    public function testGetResultThrowException(): void
    {
        $this->expectException(AssessmentResultGetterException::class);

        $this->assessmentTestLoaderMock
            ->expects(self::once())
            ->method('loadByDeliveryIdAndLocale')
            ->with('TAO_DELIVERY_ID', null)
            ->willReturn($this->assessmentTestMock);

        $this->assessmentResultGetterMock
            ->expects(self::once())
            ->method('getResults')
            ->willThrowException(new AssessmentResultGetterException());

        $this->subject
            ->getScorableItems(
                'TAO_DELIVERY_ID',
                'TENANT_ID',
                '/',
                null
            );
    }
}