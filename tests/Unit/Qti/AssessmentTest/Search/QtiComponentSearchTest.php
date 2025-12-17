<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentTest\Search;

use App\Qti\AssessmentTest\Search\QtiComponentSearch;
use App\Qti\Model\Component;
use PHPUnit\Framework\TestCase;
use qtism\data\QtiComponent;
use qtism\data\QtiComponentCollection;

final class QtiComponentSearchTest extends TestCase
{
    private QtiComponentSearch $qtiComponentSearch;

    protected function setUp(): void
    {
        $this->qtiComponentSearch = new QtiComponentSearch();
    }

    public function testSearchByClassNameAndReturnEmpty(): void
    {
        self::assertCount(
            0,
            $this->qtiComponentSearch->searchByClassName(['elements' => []], 'UploadInteraction')
        );
    }

    public function testSearchByClassNameAndReturnComponent(): void
    {
        self::assertInstanceOf(
            Component::class,
            $this->qtiComponentSearch->searchByClassName(
                [
                    'elements' => [
                        'id' => [
                            'qtiClass' => 'uploadInteraction',
                            'attributes' => [
                                'format' => 'format',
                                'responseIdentifier' => 'RESPONSE'
                            ]
                        ]
                    ]
                ], 'uploadInteraction')[0]
        );

    }
}
