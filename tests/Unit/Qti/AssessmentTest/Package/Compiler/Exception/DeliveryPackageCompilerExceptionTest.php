<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentTest\Package\Compiler\Exception;

use App\Qti\AssessmentTest\Package\Compiler\Exception\DeliveryPackageCompilerException;
use PHPUnit\Framework\TestCase;

class DeliveryPackageCompilerExceptionTest extends TestCase
{
    public function testException(): void
    {
        $this->expectException(DeliveryPackageCompilerException::class);
        throw new DeliveryPackageCompilerException();
    }
}
