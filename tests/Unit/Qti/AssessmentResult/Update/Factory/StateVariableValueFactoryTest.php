<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Factory;

use App\Qti\AssessmentResult\Update\Factory\StateVariableValueFactory;
use PHPUnit\Framework\TestCase;
use qtism\common\datatypes\QtiBoolean;
use qtism\common\datatypes\QtiDatatype;
use qtism\common\datatypes\QtiDuration;
use qtism\common\datatypes\QtiFloat;
use qtism\common\datatypes\QtiIdentifier;
use qtism\common\datatypes\QtiInteger;
use qtism\common\datatypes\QtiString;
use qtism\common\enums\BaseType;
use qtism\data\state\Value;

class StateVariableValueFactoryTest extends TestCase
{
    /** @var StateVariableValueFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new StateVariableValueFactory();
    }

    /**
     * @dataProvider sourceValuesProvider
     */
    public function testItCanCreateQtiValueProperly(int $baseType, $value, QtiDatatype $result, string $msg): void
    {
        self::assertEquals($result, $this->subject->createQtiValue($baseType, $value), $msg);
    }


    public function sourceValuesProvider(): array
    {
        return [
            [BaseType::IDENTIFIER, 'identifier', new QtiIdentifier('identifier'), 'qti identifier'],
            [BaseType::BOOLEAN, true, new QtiBoolean(true), 'qti boolean'],
            [BaseType::INTEGER, 10, new QtiInteger(10), 'qti integer'],
            [BaseType::FLOAT, 7.5, new QtiFloat(7.5), 'qti float'],
            [BaseType::DURATION, 'P2Y4DT6H8M', new QtiDuration('P2Y4DT6H8M'), 'qti interval'],
            [100, 'invalidBaseType', new QtiString('invalidBaseType'), 'invalid base type, fallback to string'],
            [BaseType::FLOAT, new Value(new QtiFloat(123.00)), new QtiFloat(123.00), 'Value() content'],
            [BaseType::FLOAT, new QtiFloat(12.34), new QtiFloat(12.34), 'QtiDatatype instance']
        ];
    }
}
