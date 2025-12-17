<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Updater;

use App\Qti\AssessmentResult\Component\AssessmentResultComponentNavigator;
use App\Qti\AssessmentResult\Update\Factory\ResultOutcomeVariableUpdateFactory;
use App\Qti\AssessmentResult\Update\Updater\AssessmentResultOutcomeVariableUpdater;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use qtism\data\results\ItemResult;
use qtism\data\results\ItemVariableCollection;
use qtism\data\results\ResultOutcomeVariable;
use qtism\data\state\ValueCollection;

class AssessmentResultOutcomeVariableUpdaterTest extends TestCase
{
    /** @var ResultOutcomeVariableUpdateFactory|MockObject */
    private $variableUpdateFactoryMock;

    /** @var AssessmentResultComponentNavigator|MockObject */
    private $componentNavigatorMock;

    /** @var AssessmentResultOutcomeVariableUpdater */
    private $subject;

    protected function setUp(): void
    {
        $this->variableUpdateFactoryMock = $this->createMock(ResultOutcomeVariableUpdateFactory::class);
        $this->componentNavigatorMock = $this->createMock(AssessmentResultComponentNavigator::class);

        $this->subject = new AssessmentResultOutcomeVariableUpdater(
            $this->variableUpdateFactoryMock,
            $this->componentNavigatorMock
        );
    }

    public function testItReplacesVariableValue(): void
    {
        $variableId = 'variable-id';
        $score = 5.0;
        $itemResultMock = $this->createMock(ItemResult::class);

        $variableMock = $this->createMock(ResultOutcomeVariable::class);

        $this->componentNavigatorMock
            ->expects(self::once())
            ->method('findResultOutcomeVariableById')
            ->willReturn($variableMock);

        $variableMock
            ->expects(self::once())
            ->method('setValues')
            ->willReturnCallback(function(ValueCollection $valueCollection) use ($score, $variableMock) {
                self::assertSame((string)$score, (string) $valueCollection[0]->getValue());
                return $variableMock;
            });

        $this->subject->replaceVariableValue($variableId, $score, $itemResultMock);
    }

    public function testItCreatesVariableIfNotExistsOnValueReplacement(): void
    {
        $variableId = 'variable-id';
        $score = 5.0;
        $itemResultMock = $this->createMock(ItemResult::class);

        $this->componentNavigatorMock
            ->expects(self::once())
            ->method('findResultOutcomeVariableById')
            ->willReturn(null);

        $itemResultMock
            ->expects(self::once())
            ->method('getItemVariables')
            ->willReturn(new ItemVariableCollection());

        $this->subject->replaceVariableValue($variableId, $score, $itemResultMock);
    }

    public function testItAddsValueToVariable(): void
    {
        $variableId = 'variable-id';
        $originalValue = 4.0;
        $valueToAdd = 5.0;
        $itemResultMock = $this->createMock(ItemResult::class);

        $variableMock = $this->createMock(ResultOutcomeVariable::class);

        $this->componentNavigatorMock
            ->expects(self::once())
            ->method('findResultOutcomeVariableById')
            ->willReturn($variableMock);

        $this->componentNavigatorMock
            ->expects(self::once())
            ->method('getOutcomeVariableStringValue')
            ->with($variableMock)
            ->willReturn((string)$originalValue);

        $variableMock
            ->expects(self::once())
            ->method('setValues')
            ->willReturnCallback(function(ValueCollection $valueCollection) use ($valueToAdd, $originalValue, $variableMock) {
                $expected = $valueToAdd + $originalValue;
                self::assertSame((string)$expected, (string) $valueCollection[0]->getValue());
                return $variableMock;
            });

        $this->subject->addValueToVariable($variableId, $valueToAdd, $itemResultMock);
    }

    public function testItCreatesVariableIfNotExistsOnAddingValue(): void
    {
        $variableId = 'variable-id';
        $originalValue = 4.0;
        $valueToAdd = 5.0;
        $itemResultMock = $this->createMock(ItemResult::class);

        $this->componentNavigatorMock
            ->expects(self::once())
            ->method('findResultOutcomeVariableById')
            ->willReturn(null);

        $itemResultMock
            ->expects(self::once())
            ->method('getItemVariables')
            ->willReturn(new ItemVariableCollection());

        $this->componentNavigatorMock
            ->expects(self::once())
            ->method('getOutcomeVariableStringValue')
            ->willReturn((string)$originalValue);

        $this->subject->addValueToVariable($variableId, $valueToAdd, $itemResultMock);
    }
}
