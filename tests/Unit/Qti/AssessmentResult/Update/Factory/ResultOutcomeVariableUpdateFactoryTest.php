<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Factory;

use App\Qti\AssessmentResult\Update\Factory\ResultOutcomeVariableUpdateFactory;
use PHPUnit\Framework\TestCase;
use qtism\common\datatypes\QtiBoolean;
use qtism\common\datatypes\QtiFloat;
use qtism\common\datatypes\QtiIdentifier;
use qtism\common\datatypes\QtiString;
use qtism\common\enums\BaseType;
use qtism\common\enums\Cardinality;
use qtism\runtime\common\OutcomeVariable;

class ResultOutcomeVariableUpdateFactoryTest extends TestCase
{
    /** @var ResultOutcomeVariableUpdateFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new ResultOutcomeVariableUpdateFactory();
    }

    public function testItCreatesBooleanOutcomeVariable(): void
    {
        $manuallyCreated = $this->subject->createBooleanOutcomeVariable('true', 'identifier');

        $outcomeVariable = new OutcomeVariable(
            'identifier',
            Cardinality::SINGLE,
            BaseType::BOOLEAN,
            new QtiBoolean(true)
        );
        $outcomeVariableBased = $this->subject->createFromOutcomeVariable($outcomeVariable);

        foreach ([$manuallyCreated, $outcomeVariableBased] as $variable) {
            self::assertSame('true', $variable->getValue());
            self::assertSame('identifier', $variable->getIdentifier());
            self::assertSame('boolean', $variable->getBaseType());
            self::assertSame('single', $variable->getCardinality());
        }
    }

    public function testItCreatesFloatOutcomeVariable(): void
    {
        $manuallyCreated = $this->subject->createFloatOutcomeVariable('1.23', 'identifier');

        $outcomeVariable = new OutcomeVariable(
            'identifier',
            Cardinality::SINGLE,
            BaseType::FLOAT,
            new QtiFloat(1.23)
        );
        $outcomeVariableBased = $this->subject->createFromOutcomeVariable($outcomeVariable);

        foreach ([$manuallyCreated, $outcomeVariableBased] as $variable) {
            self::assertSame('1.23', $variable->getValue());
            self::assertSame('identifier', $variable->getIdentifier());
            self::assertSame('float', $variable->getBaseType());
            self::assertSame('single', $variable->getCardinality());
        }
    }

    public function testItCreatesIdentifierOutcomeVariable(): void
    {
        $manuallyCreated = $this->subject->createIdentifierOutcomeVariable('identifier', 'identifier');

        $outcomeVariable = new OutcomeVariable(
            'identifier',
            Cardinality::SINGLE,
            BaseType::IDENTIFIER,
            new QtiIdentifier('identifier')
        );
        $outcomeVariableBased = $this->subject->createFromOutcomeVariable($outcomeVariable);

        foreach ([$manuallyCreated, $outcomeVariableBased] as $variable) {
            self::assertSame('identifier', $variable->getValue());
            self::assertSame('identifier', $variable->getIdentifier());
            self::assertSame('identifier', $variable->getBaseType());
            self::assertSame('single', $variable->getCardinality());
        }
    }

    public function testItCreatesStringOutcomeVariable(): void
    {
        $manuallyCreated = $this->subject->createStringOutcomeVariable('hello', 'identifier');

        $outcomeVariable = new OutcomeVariable(
            'identifier',
            Cardinality::SINGLE,
            BaseType::STRING,
            new QtiString('hello')
        );
        $outcomeVariableBased = $this->subject->createFromOutcomeVariable($outcomeVariable);

        foreach ([$manuallyCreated, $outcomeVariableBased] as $variable) {
            self::assertSame('hello', $variable->getValue());
            self::assertSame('identifier', $variable->getIdentifier());
            self::assertSame('string', $variable->getBaseType());
            self::assertSame('single', $variable->getCardinality());
        }
    }
}
