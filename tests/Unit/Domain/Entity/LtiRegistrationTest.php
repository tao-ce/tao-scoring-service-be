<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\LtiKeyChain;
use App\Domain\Entity\LtiPlatform;
use App\Domain\Entity\LtiRegistration;
use App\Domain\Entity\LtiTool;
use PHPUnit\Framework\TestCase;

class LtiRegistrationTest extends TestCase
{
    private LtiRegistration $subject;
    private LtiPlatform $ltiPlatformMock;
    private LtiTool $ltiToolMock;
    private LtiKeyChain $platformLtiKeyChainMock;
    private LtiKeyChain $toolLtiKeyChainMock;

    protected function setUp(): void
    {
        $this->ltiPlatformMock = $this->createMock(LtiPlatform::class);
        $this->ltiToolMock = $this->createMock(LtiTool::class);
        $this->platformLtiKeyChainMock = $this->createMock(LtiKeyChain::class);
        $this->toolLtiKeyChainMock = $this->createMock(LtiKeyChain::class);

        $this->subject = new LtiRegistration(
            'id',
            'clientId',
            ['deploymentId'],
            'platformJwksUrl',
            'toolJwksUrl',
            $this->platformLtiKeyChainMock,
            $this->toolLtiKeyChainMock,
            $this->ltiToolMock,
            $this->ltiPlatformMock,
        );
    }

    public function testGetters(): void
    {
        $this->assertSame('id', $this->subject->getId());
        $this->assertSame('clientId', $this->subject->getClientId());
        $this->assertSame(['deploymentId'], $this->subject->getDeploymentIds());
        $this->assertSame('platformJwksUrl', $this->subject->getPlatformJwksUrl());
        $this->assertSame('toolJwksUrl', $this->subject->getToolJwksUrl());
        $this->assertSame($this->platformLtiKeyChainMock, $this->subject->getPlatformKeyChain());
        $this->assertSame($this->toolLtiKeyChainMock, $this->subject->getToolKeyChain());
        $this->assertSame($this->ltiToolMock, $this->subject->getLtiTool());
        $this->assertSame($this->ltiPlatformMock, $this->subject->getLtiPlatform());
    }
}
