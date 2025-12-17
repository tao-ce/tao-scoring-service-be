<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Factory;

use App\Qti\AssessmentResult\Component\AssessmentResultComponentNavigator;
use App\Qti\AssessmentResult\Update\Factory\ResultProcessingItemSessionFactory;
use App\Qti\AssessmentResult\Update\Factory\ResultProcessingStateFactory;
use App\Qti\AssessmentResult\Update\Factory\StateVariableFactory;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use qtism\common\collections\IdentifierCollection;
use qtism\data\ExtendedAssessmentItemRef;
use qtism\data\results\AssessmentResult;
use qtism\data\results\ItemResult;
use qtism\data\results\ResultOutcomeVariable;

class ResultProcessingStateFactoryTest extends TestCase
{
    /** @var AssessmentResultComponentNavigator|MockObject */
    private $resultComponentNavigatorMock;

    /** @var ResultProcessingItemSessionFactory|MockObject */
    private $itemSessionFactoryMock;

    /** @var StateVariableFactory|MockObject */
    private $stateVariableFactoryMock;

    /** @var ResultProcessingStateFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->resultComponentNavigatorMock = $this->createMock(AssessmentResultComponentNavigator::class);
        $this->itemSessionFactoryMock = $this->createMock(ResultProcessingItemSessionFactory::class);
        $this->stateVariableFactoryMock = $this->createMock(StateVariableFactory::class);

        $this->subject = new ResultProcessingStateFactory(
            $this->resultComponentNavigatorMock,
            $this->itemSessionFactoryMock,
            $this->stateVariableFactoryMock
        );
    }

    public function testItCreatesStateComponent(): void
    {
        for ($i = 0, $testItems = []; $i < 10; $i++) {
            $itemRef = $this->createMock(ExtendedAssessmentItemRef::class);
            $itemRef->method('getCategories')->willReturn(new IdentifierCollection());

            $item = $this->createMock(AssessmentItemInterface::class);
            $item->method('getItemRef')->willReturn($itemRef);

            $testItems["item-$i"] = $item;
        }

        $testMock = $this->createMock(AssessmentTestInterface::class);
        $testMock->method('getSections')->willReturn([]);
        $testMock->method('getItems')->willReturn($testItems);

        $resultMock = $this->createMock(AssessmentResult::class);

        $testOutcomeVariables = array_map(function () {
            return $this->createMock(ResultOutcomeVariable::class);
        }, range(1, 10));

        $this->resultComponentNavigatorMock
            ->expects(self::once())
            ->method('findAllResultOutcomeVariables')
            ->with($resultMock)
            ->willReturn($testOutcomeVariables);

        $this->resultComponentNavigatorMock
            ->expects(self::exactly(count($testItems)))
            ->method('findItemResultById')
            ->willReturnCallback(function (string $itemId) {
                // one of the items does not exist in result object
                return $itemId !== 'item-0' ? $this->createMock(ItemResult::class) : null;
            });

        $this->itemSessionFactoryMock
            // one of the items does not exist in result object
            ->expects(self::exactly(count($testItems) - 1))
            ->method('createItemSession')
            ->with(
                self::isInstanceOf(ExtendedAssessmentItemRef::class),
                self::isInstanceOf(ItemResult::class)
            );

        $this->subject->createStateComponent($testMock, $resultMock);
    }
}
