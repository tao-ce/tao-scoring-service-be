<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Component;

class ComponentIdentifiersGetter
{
    private string $componentIdentifiers;
    private ?array $identifiers = null;

    public function __construct(string $componentIdentifiers)
    {
        $this->componentIdentifiers = $componentIdentifiers;
    }

    public function getComponentIdentifiers(): array
    {
        if (null === $this->identifiers) {
            $this->identifiers = $this->createIdentifiers();
        }

        return $this->identifiers;
    }

    private function createIdentifiers(): array
    {
        return array_values(
            array_map(
                static function ($componentIdentifier) {
                    return trim($componentIdentifier);
                },
                array_filter(
                    explode(',', $this->componentIdentifiers),
                    static function ($componentIdentifier) {
                        return is_string($componentIdentifier) && !empty(trim($componentIdentifier));
                    }
                )
            )
        );
    }
}
