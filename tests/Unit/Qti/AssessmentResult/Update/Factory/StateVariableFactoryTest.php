<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Factory;

use App\Qti\AssessmentResult\Update\Factory\StateVariableFactory;
use App\Qti\AssessmentResult\Update\Factory\StateVariableValueFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use qtism\common\datatypes\QtiIdentifier;
use qtism\common\datatypes\QtiString;
use qtism\common\enums\BaseType;
use qtism\common\enums\Cardinality;
use qtism\data\results\ResultOutcomeVariable;
use qtism\data\state\Value;
use qtism\data\state\ValueCollection;
use RuntimeException;

class StateVariableFactoryTest extends TestCase
{
    /** @var StateVariableValueFactory|MockObject */
    private $variableValueFactoryMock;

    /** @var StateVariableValueFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->variableValueFactoryMock = $this->createMock(StateVariableValueFactory::class);

        $this->subject = new StateVariableFactory(
            $this->variableValueFactoryMock,
            $this->createMock(LoggerInterface::class)
        );
    }

    public function testItCreatesStateVariableFromResultOutcomeVariable(): void
    {
        $identifier = 'identifier';
        $cardinality = Cardinality::SINGLE;
        $baseType = BaseType::STRING;
        $value = 'hello';

        $resultOutcomeVariable = new ResultOutcomeVariable(
            new QtiIdentifier($identifier),
            $cardinality,
            $baseType,
            new ValueCollection([new Value($value)])
        );

        $this->variableValueFactoryMock
            ->expects(self::once())
            ->method('createQtiValue')
            ->with($baseType, self::isInstanceOf(Value::class))
            ->willReturn(new QtiString($value));

        $stateVariable = $this->subject->createFromResultOutcomeVariable($resultOutcomeVariable);

        self::assertEquals($identifier, $stateVariable->getIdentifier());
        self::assertEquals($cardinality, $stateVariable->getCardinality());
        self::assertEquals($baseType, $stateVariable->getBaseType());
        self::assertEquals($value, $stateVariable->getValue());
    }

    public function testItDoesNotFailOnCopyingVariableValueError(): void
    {
        $identifier = 'identifier';
        $cardinality = Cardinality::SINGLE;
        $baseType = BaseType::STRING;
        $value = 'hello';

        $resultOutcomeVariable = new ResultOutcomeVariable(
            new QtiIdentifier($identifier),
            $cardinality,
            $baseType,
            new ValueCollection([new Value($value)])
        );

        $this->variableValueFactoryMock
            ->expects(self::once())
            ->method('createQtiValue')
            ->willThrowException(new RuntimeException('unable to create value'));

        $stateVariable = $this->subject->createFromResultOutcomeVariable($resultOutcomeVariable);

        self::assertEquals($identifier, $stateVariable->getIdentifier());
        self::assertEquals($cardinality, $stateVariable->getCardinality());
        self::assertEquals($baseType, $stateVariable->getBaseType());
        self::assertNull($stateVariable->getValue());
    }
}
