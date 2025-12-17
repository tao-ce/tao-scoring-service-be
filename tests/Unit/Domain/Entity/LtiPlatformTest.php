<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\LtiPlatform;
use PHPUnit\Framework\TestCase;

class LtiPlatformTest extends TestCase
{
    private LtiPlatform $subject;

    protected function setUp(): void
    {
        $this->subject = new LtiPlatform(
            'id',
            'name',
            'audience',
            'oidcAuthenticationUrl',
            'oAuth2AccessTokenUrl',
        );
    }

    public function testGetters(): void
    {
        $this->assertSame('id', $this->subject->getId());
        $this->assertSame('name', $this->subject->getName());
        $this->assertSame('audience', $this->subject->getAudience());
        $this->assertSame('oidcAuthenticationUrl', $this->subject->getOidcAuthenticationUrl());
        $this->assertSame('oAuth2AccessTokenUrl', $this->subject->getOAuth2AccessTokenUrl());
    }
}
