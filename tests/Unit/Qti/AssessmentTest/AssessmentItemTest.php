<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentTest;

use App\Qti\AssessmentResult\AssessmentItemResponse;
use App\Qti\AssessmentTest\AssessmentItem;
use App\Qti\Model\Component;
use PHPUnit\Framework\TestCase;
use qtism\data\ExtendedAssessmentItemRef;
use qtism\data\state\OutcomeDeclaration;
use qtism\data\state\OutcomeDeclarationCollection;

final class AssessmentItemTest extends TestCase
{
    /**
     * @dataProvider isExternallyScoredDataProvider
     */
    public function testIsExternallyScored(ExtendedAssessmentItemRef $itemRef, bool $expectedValue): void
    {
        self::assertSame($expectedValue, (new AssessmentItem($itemRef))->isExternallyScored());
    }

    public function isExternallyScoredDataProvider(): array
    {
        return [
            'no-outcomes' => [
                new ExtendedAssessmentItemRef('item-id', 'item-href'),
                false
            ],
            'without-external-outcomes' => [
                $this->createItemRefMock('isExternallyScored', false),
                false
            ],
            'with-external-outcomes' => [
                $this->createItemRefMock('isExternallyScored', true),
                true
            ],
        ];
    }

    /**
     * @dataProvider isHumanScoredDataProvider
     */
    public function testIsHumanScored(ExtendedAssessmentItemRef $itemRef, bool $expectedValue): void
    {
        self::assertSame($expectedValue, (new AssessmentItem($itemRef))->isHumanScored());
    }

    public function isHumanScoredDataProvider(): array
    {
        return [
            'no-outcomes' => [
                new ExtendedAssessmentItemRef('item-id', 'item-href'),
                false
            ],
            'with-no-human-outcomes' => [
                $this->createItemRefMock('isScoredByHuman', false),
                false
            ],
            'with-human-outcomes' => [
                $this->createItemRefMock('isScoredByHuman', true),
                true
            ],
        ];
    }

    public function testGetHumanScoredOutcomeDeclarations(): void
    {
        $outcomes = (new AssessmentItem($this->createItemRefMock('isScoredByHuman', true)))->getHumanScoredOutcomeDeclarations();

        self::assertCount(1, $outcomes);
        self::assertArrayHasKey('outcome-1', $outcomes);
    }

    public function testHasComponentByIdentifierReturnFalse(): void
    {
        $extendedAssessmentItemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);

        $qtiComponentMock = $this->createMock(Component::class);
        $qtiComponentMock->method('getQtiClassName')->willReturn('extendedTextInteraction');

        $assessmentItem = new AssessmentItem($extendedAssessmentItemRefMock);
        $assessmentItem->addComponent($qtiComponentMock);

        self::assertFalse($assessmentItem->hasComponentByIdentifier('uploadInteraction'));
    }

    public function testHasComponentByIdentifierReturnTrue(): void
    {
        $extendedAssessmentItemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);

        $qtiComponentMock = $this->createMock(Component::class);
        $qtiComponentMock->method('getQtiClassName')->willReturn('uploadInteraction');

        $assessmentItem = new AssessmentItem($extendedAssessmentItemRefMock);
        $assessmentItem->addComponent($qtiComponentMock);

        self::assertTrue($assessmentItem->hasComponentByIdentifier('uploadInteraction'));
    }

    public function testGetComponents(): void
    {
        $extendedAssessmentItemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);

        $qtiComponentMock = $this->createMock(Component::class);
        $qtiComponentMock->method('getQtiClassName')->willReturn('uploadInteraction');

        $assessmentItem = new AssessmentItem($extendedAssessmentItemRefMock);
        $assessmentItem->addComponent($qtiComponentMock);

        self::assertSame([$qtiComponentMock], $assessmentItem->getComponents());
    }

    public function testSetItemResponse(): void
    {
        $extendedAssessmentItemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);

        $assessmentItemResponseMock = $this->createMock(AssessmentItemResponse::class);

        $assessmentItem = new AssessmentItem($extendedAssessmentItemRefMock);
        $assessmentItem->setItemResponse($assessmentItemResponseMock);

        self::assertSame($assessmentItemResponseMock, $assessmentItem->getItemResponse());
    }

    private function createItemRefMock(string $methodToBeCalled, bool $valueToBeReturned): ExtendedAssessmentItemRef
    {
        $outcomeDeclarationMock = $this->createMock(OutcomeDeclaration::class);
        $outcomeDeclarationMock
            ->method('getIdentifier')
            ->willReturn('outcome-1');

        $outcomeDeclarationMock
            ->expects(self::once())
            ->method($methodToBeCalled)
            ->willReturn($valueToBeReturned);

        $itemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);
        $itemRefMock
            ->expects(self::once())
            ->method('getOutcomeDeclarations')
            ->willReturn(new OutcomeDeclarationCollection([$outcomeDeclarationMock]));

        return $itemRefMock;
    }
}
