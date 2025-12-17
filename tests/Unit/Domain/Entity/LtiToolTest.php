<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\LtiTool;
use PHPUnit\Framework\TestCase;

class LtiToolTest extends TestCase
{
    private LtiTool $subject;

    protected function setUp(): void
    {
        $this->subject = new LtiTool(
            'id',
            'name',
            'audience',
            'oidcInitiationUrl',
            'launchUrl',
            'deepLinkingUrl',
        );
    }

    public function testGetters(): void
    {
        $this->assertSame('id', $this->subject->getId());
        $this->assertSame('name', $this->subject->getName());
        $this->assertSame('audience', $this->subject->getAudience());
        $this->assertSame('oidcInitiationUrl', $this->subject->getOidcInitiationUrl());
        $this->assertSame('launchUrl', $this->subject->getLaunchUrl());
        $this->assertSame('deepLinkingUrl', $this->subject->getDeepLinkingUrl());
    }
}
