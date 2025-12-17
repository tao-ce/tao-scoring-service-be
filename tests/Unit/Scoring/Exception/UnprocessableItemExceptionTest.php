<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Exception;

use App\Scoring\Exception\UnprocessableItemException;
use PHPUnit\Framework\TestCase;

class UnprocessableItemExceptionTest extends TestCase
{
    public function testScoringEngineNotFound(): void
    {
        $this->expectException(UnprocessableItemException::class);
        $this->expectExceptionMessage('The following item cannot be processed by any Scoring Engine: foo');

        throw UnprocessableItemException::scoringEngineNotFound("foo");
    }
}
