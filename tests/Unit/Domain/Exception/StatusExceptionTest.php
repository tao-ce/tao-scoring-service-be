<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Exception;

use App\Domain\Exception\StatusException;
use PHPUnit\Framework\TestCase;

final class StatusExceptionTest extends TestCase
{
    public function testInvalidSystemUserRole(): void
    {
        $this->expectException(StatusException::class);
        $this->expectExceptionMessage(
            '"foo" is not on a list of allowed statuses: (scheduled, pending, scored, appealScored, failed, cancelled)'
        );

        throw StatusException::invalidValue('foo');
    }
}
