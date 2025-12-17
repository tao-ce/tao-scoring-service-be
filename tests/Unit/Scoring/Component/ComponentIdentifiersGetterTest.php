<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Component;

use App\Scoring\Component\ComponentIdentifiersGetter;
use PHPUnit\Framework\TestCase;

final class ComponentIdentifiersGetterTest extends TestCase
{
    /**
     * @dataProvider providerComponentIdentifiers
     */
    public function testGetComponentIdentifiers(string $componentIdentifiers, array $expectedComponentIdentifiers): void
    {
        $componentIdentifiersGetter = new ComponentIdentifiersGetter($componentIdentifiers);

        self::assertSame(
            $expectedComponentIdentifiers,
            $componentIdentifiersGetter->getComponentIdentifiers()
        );
    }

    public function providerComponentIdentifiers(): array
    {
        return [
            'empty' => ['', []],
            'empty-with-comma' => [',,,,,,', []],
            'one-identifier' => [',,extendedTextInteraction,,,,', ['extendedTextInteraction']],
            'one-identifier-with-blank-spaces' => [',, extendedTextInteraction ,,,,', ['extendedTextInteraction']],
            'two-identifiers' => [
                'extendedTextInteraction,,,uploadInteraction,,,',
                ['extendedTextInteraction', 'uploadInteraction']
            ],
            'two-identifiers-with-blank-spaces' => [
                '   extendedTextInteraction, , , uploadInteraction,,   ,',
                ['extendedTextInteraction', 'uploadInteraction']
            ],
        ];
    }
}
