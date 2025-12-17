<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Search;

use App\Qti\Model\Component;

final class QtiComponentSearch implements QtiComponentSearchInterface
{
    public function searchByClassName(array $itemData, string $qtiClassName): array
    {
        $elements = $itemData['elements'];
        $componentsSearchByClassName = [];

        foreach ($elements as $id => $element) {
            if ($element['qtiClass'] == $qtiClassName) {
                $component = new Component(
                    $id,
                    $element['attributes']['format'] ?? null,
                    $qtiClassName,
                    $element['attributes']['responseIdentifier']
                );
                $componentsSearchByClassName = [...$componentsSearchByClassName, ...[$component]];
            }
        }
        return $componentsSearchByClassName;
    }
}
