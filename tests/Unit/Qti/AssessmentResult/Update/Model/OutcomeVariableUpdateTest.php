<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Model;

use App\Qti\AssessmentResult\Update\Model\OutcomeVariableUpdate;
use PHPUnit\Framework\TestCase;

class OutcomeVariableUpdateTest extends TestCase
{
    public function testItCanBeCreated(): void
    {
        $value = 'value';
        $identifier = 'identifier';
        $baseType = 'string';
        $cardinality = 'single';

        $subject = new OutcomeVariableUpdate($value, $identifier, $baseType, $cardinality);

        self::assertSame($value, $subject->getValue());
        self::assertSame($identifier, $subject->getIdentifier());
        self::assertSame($baseType, $subject->getBaseType());
        self::assertSame($cardinality, $subject->getCardinality());
    }
}
