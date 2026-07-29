<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Updater;

use App\Domain\Entity\DeliveryExecution;
use App\Qti\AssessmentResult\Component\AssessmentResultComponentNavigator;
use App\Qti\AssessmentResult\Update\Factory\ResultOutcomeVariableUpdateFactory;
use App\Qti\AssessmentResult\Update\Factory\ResultProcessingEngineFactory;
use App\Qti\AssessmentResult\Update\Factory\ResultProcessingStateFactory;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Update\Model\ResultProcessingState;
use App\Qti\AssessmentResult\Update\Model\TestResultUpdate;
use App\Qti\AssessmentResult\Update\Updater\AssessmentResultTestLevelUpdater;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use qtism\common\datatypes\QtiString;
use qtism\data\processing\OutcomeProcessing;
use qtism\data\results\AssessmentResult;
use qtism\data\results\ResultOutcomeVariable;
use qtism\runtime\common\OutcomeVariable;
use qtism\runtime\processing\OutcomeProcessingEngine;

class AssessmentResultTestLevelUpdaterTest extends TestCase
{
    /** @var AssessmentResultComponentNavigator|MockObject */
    private $resultComponentNavigatorMock;

    /** @var ResultProcessingStateFactory|MockObject */
    private $stateFactoryMock;

    /** @var ResultProcessingEngineFactory|MockObject */
    private $engineFactoryMock;

    /** @var ResultOutcomeVariableUpdateFactory|MockObject */
    private $variableUpdateFactoryMock;

    /** @var AssessmentResultTestLevelUpdater */
    private $subject;

    protected function setUp(): void
    {
        $this->resultComponentNavigatorMock = $this->createMock(AssessmentResultComponentNavigator::class);
        $this->stateFactoryMock = $this->createMock(ResultProcessingStateFactory::class);
        $this->engineFactoryMock = $this->createMock(ResultProcessingEngineFactory::class);
        $this->variableUpdateFactoryMock = $this->createMock(ResultOutcomeVariableUpdateFactory::class);

        $this->subject = new AssessmentResultTestLevelUpdater(
            $this->resultComponentNavigatorMock,
            $this->stateFactoryMock,
            $this->engineFactoryMock,
            $this->variableUpdateFactoryMock
        );
    }

    public function testItUpdatesTestLevelVariables(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getScorableTest')->willReturn(null);
        $testMock = $this->createMock(AssessmentTestInterface::class);
        $resultMock = $this->createMock(AssessmentResult::class);
        $updateMock = $this->createMock(AssessmentResultUpdate::class);

        $updateMock
            ->expects(self::once())
            ->method('setTestResult')
            ->with(self::isInstanceOf(TestResultUpdate::class));

        $outcomeProcessingMock = $this->createMock(OutcomeProcessing::class);
        $testMock
            ->expects(self::exactly(2))
            ->method('getOutcomeProcessing')
            ->willReturn($outcomeProcessingMock);

        $stateMock = $this->createMock(ResultProcessingState::class);
        $this->stateFactoryMock
            ->expects(self::once())
            ->method('createStateComponent')
            ->with($testMock, $resultMock)
            ->willReturn($stateMock);

        $engineMock = $this->createMock(OutcomeProcessingEngine::class);
        $this->engineFactoryMock
            ->expects(self::once())
            ->method('createEngine')
            ->with($outcomeProcessingMock, $stateMock)
            ->willReturn($engineMock);

        $engineMock
            ->expects(self::once())
            ->method('process');

        $testVariable = $this->createMock(ResultOutcomeVariable::class);

        $testVariables = ['var-1' => $testVariable];

        $this->resultComponentNavigatorMock
            ->expects(self::once())
            ->method('findAllResultOutcomeVariables')
            ->with($resultMock)
            ->willReturn($testVariables);

        $stateVariableMock = $this->createMock(OutcomeVariable::class);
        $stateMock
            ->expects(self::exactly(2))
            ->method('getVariable')
            ->willReturnCallback(function(string $id) use ($stateVariableMock) {
                return $id === 'var-1' ? $stateVariableMock : null;
            });

        // values are different, variable should be updated
        $newValue = new QtiString('2.0');
        $originalValue = '1.0';

        $this->resultComponentNavigatorMock
            ->expects(self::exactly(count($testVariables)))
            ->method('getOutcomeVariableStringValue')
            ->willReturn($originalValue);

        $stateVariableMock
            ->expects(self::exactly(count($testVariables)))
            ->method('getValue')
            ->willReturn($newValue);

        // this method called when variable added to update object
        $this->variableUpdateFactoryMock
            ->expects(self::exactly(count($testVariables)))
            ->method('createFromOutcomeVariable')
            ->with($stateVariableMock);

        $this->subject->update($deliveryExecutionMock, $testMock, $resultMock, $updateMock);
    }

    public function testItDoesNotUpdatesTestLevelVariablesIfValueWasNotChanged(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getScorableTest')->willReturn(null);
        $testMock = $this->createMock(AssessmentTestInterface::class);
        $resultMock = $this->createMock(AssessmentResult::class);
        $updateMock = $this->createMock(AssessmentResultUpdate::class);

        $updateMock
            ->expects(self::once())
            ->method('setTestResult')
            ->with(self::isInstanceOf(TestResultUpdate::class));

        $outcomeProcessingMock = $this->createMock(OutcomeProcessing::class);
        $testMock
            ->expects(self::exactly(2))
            ->method('getOutcomeProcessing')
            ->willReturn($outcomeProcessingMock);

        $stateMock = $this->createMock(ResultProcessingState::class);
        $this->stateFactoryMock
            ->expects(self::once())
            ->method('createStateComponent')
            ->with($testMock, $resultMock)
            ->willReturn($stateMock);

        $engineMock = $this->createMock(OutcomeProcessingEngine::class);
        $this->engineFactoryMock
            ->expects(self::once())
            ->method('createEngine')
            ->with($outcomeProcessingMock, $stateMock)
            ->willReturn($engineMock);

        $engineMock
            ->expects(self::once())
            ->method('process');

        $testVariable = $this->createMock(ResultOutcomeVariable::class);

        $testVariables = ['var-1' => $testVariable];

        $this->resultComponentNavigatorMock
            ->expects(self::once())
            ->method('findAllResultOutcomeVariables')
            ->with($resultMock)
            ->willReturn($testVariables);

        $stateVariableMock = $this->createMock(OutcomeVariable::class);
        $stateMock
            ->expects(self::exactly(2))
            ->method('getVariable')
            ->willReturnCallback(function(string $id) use ($stateVariableMock) {
                return $id === 'var-1' ? $stateVariableMock : null;
            });

        // values are the same, variable should not be updated
        $newValue = new QtiString('1.0');
        $originalValue = '1.0';

        $this->resultComponentNavigatorMock
            ->expects(self::exactly(count($testVariables)))
            ->method('getOutcomeVariableStringValue')
            ->willReturn($originalValue);

        $stateVariableMock
            ->expects(self::exactly(count($testVariables)))
            ->method('getValue')
            ->willReturn($newValue);

        // this method is not called because variable not added to update object
        $this->variableUpdateFactoryMock
            ->expects(self::never())
            ->method('createFromOutcomeVariable');

        $this->subject->update($deliveryExecutionMock, $testMock, $resultMock, $updateMock);
    }

    public function testItUpdatesLtiOutcomeVariable(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getScorableTest')->willReturn(null);
        $testMock = $this->createMock(AssessmentTestInterface::class);
        $resultMock = $this->createMock(AssessmentResult::class);
        $updateMock = $this->createMock(AssessmentResultUpdate::class);

        $updateMock
            ->expects(self::once())
            ->method('setTestResult')
            ->with(self::isInstanceOf(TestResultUpdate::class));

        $outcomeProcessingMock = $this->createMock(OutcomeProcessing::class);
        $testMock
            ->expects(self::exactly(2))
            ->method('getOutcomeProcessing')
            ->willReturn($outcomeProcessingMock);

        $stateMock = $this->createMock(ResultProcessingState::class);
        $this->stateFactoryMock
            ->expects(self::once())
            ->method('createStateComponent')
            ->with($testMock, $resultMock)
            ->willReturn($stateMock);

        $engineMock = $this->createMock(OutcomeProcessingEngine::class);
        $this->engineFactoryMock
            ->expects(self::once())
            ->method('createEngine')
            ->with($outcomeProcessingMock, $stateMock)
            ->willReturn($engineMock);

        $engineMock
            ->expects(self::once())
            ->method('process');

        $testVariable = $this->createMock(ResultOutcomeVariable::class);

        $testVariables = ['var-1' => $testVariable];

        $this->resultComponentNavigatorMock
            ->expects(self::once())
            ->method('findAllResultOutcomeVariables')
            ->with($resultMock)
            ->willReturn($testVariables);

        $stateVariableMock = $this->createMock(OutcomeVariable::class);
        $stateMock
            ->expects(self::exactly(3))
            ->method('getVariable')
            ->willReturn($stateVariableMock);

        // values are the same, variable won't be updated
        $newValue = new QtiString('1.0');
        $originalValue = '1.0';

        $this->resultComponentNavigatorMock
            ->expects(self::exactly(count($testVariables)))
            ->method('getOutcomeVariableStringValue')
            ->willReturn($originalValue);

        $stateVariableMock
            ->expects(self::exactly(2))
            ->method('getValue')
            ->willReturn($newValue);

        // this method won't be called because variable not added
        $this->variableUpdateFactoryMock
            ->expects(self::never())
            ->method('createFromOutcomeVariable')
            ->with($stateVariableMock);

        // this method called when LtiOutcome variable being updated
        $this->variableUpdateFactoryMock
            ->expects(self::once())
            ->method('createFloatOutcomeVariable')
            ->with($newValue);

        $this->subject->update($deliveryExecutionMock, $testMock, $resultMock, $updateMock);
    }

    public function testItDoesNotCalculationIfTestHasNotOutcomeProcessingRulesDefined(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getScorableTest')->willReturn(null);
        $testMock = $this->createMock(AssessmentTestInterface::class);
        $resultMock = $this->createMock(AssessmentResult::class);
        $updateMock = $this->createMock(AssessmentResultUpdate::class);

        $updateMock
            ->expects(self::once())
            ->method('setTestResult')
            ->with(self::isInstanceOf(TestResultUpdate::class));

        $testMock
            ->expects(self::once())
            ->method('getOutcomeProcessing')
            ->willReturn(null);

        $this->stateFactoryMock
            ->expects(self::never())
            ->method('createStateComponent');

        $this->engineFactoryMock
            ->expects(self::never())
            ->method('createEngine');

        $this->resultComponentNavigatorMock
            ->expects(self::never())
            ->method('findAllResultOutcomeVariables');

        $this->subject->update($deliveryExecutionMock, $testMock, $resultMock, $updateMock);
    }

}
