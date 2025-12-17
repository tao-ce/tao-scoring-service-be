<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult;

use App\Qti\AssessmentResult\AssessmentResponse;
use PHPUnit\Framework\TestCase;

final class AssessmentResponseTest extends TestCase
{
    public function testGetIdentifier(): void
    {
        $assessmentResponse = new AssessmentResponse('IDENTIFIER', 'RESPONSE');

        self::assertSame('IDENTIFIER', $assessmentResponse->getIdentifier());
    }

    public function testGetResponse(): void
    {
        $assessmentResponse = new AssessmentResponse('IDENTIFIER', 'RESPONSE');

        self::assertSame('RESPONSE', $assessmentResponse->getResponse());
    }
}
