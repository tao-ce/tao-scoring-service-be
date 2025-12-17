<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Factory\ProcessingRulesFactory;
use PHPUnit\Framework\TestCase;

final class ProcessingRulesFactoryTest extends TestCase
{
    /**
     * @dataProvider providerCreateFromArray
     */
    public function testCreateFromArray(int $expectedCount, array $rules): void
    {
        $processingRulesFactory = new ProcessingRulesFactory();
        $processingRules = $processingRulesFactory->createFromArray($rules);

        self::assertCount($expectedCount, $processingRules->getAll());
    }

    public function providerCreateFromArray(): array
    {
        return [
            'Without rules' => [0, [[]]],
            'Rule not allowed with string' => [0, [['manual' => '*']]],
            'Rule not allowed with number and boolean' => [0, [[1 => true]]],
            'Rule not allowed with boolean' => [0, [[false]]],
            'Rule not allowed with json' => [1, json_decode('[{"engine":"manual"}]', true)],
            'Rule not allowed with float' => [0, [[0.1]]],
            'Engine manual scoring rule' => [1, [['engine' => 'manual']]],
            'Engine all pattern rule' => [1, [['engine' => '*']]],
            'Schedule time rule' => [1, [['schedule' => '* * * * *']]],
        ];
    }
}
