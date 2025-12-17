<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\LtiKeyChain;
use PHPUnit\Framework\TestCase;

class LtiKeyChainTest extends TestCase
{
    private LtiKeyChain $subject;

    protected function setUp(): void
    {
        $this->subject = new LtiKeyChain(
            'id',
            'keySetName',
            'publicKey',
            'privateKey',
            'privateKeyPassphrase',
        );
    }

    public function testGetters(): void
    {
        $this->assertSame('id', $this->subject->getId());
        $this->assertSame('keySetName', $this->subject->getKeySetName());
        $this->assertSame('publicKey', $this->subject->getPublicKey());
        $this->assertSame('privateKey', $this->subject->getPrivateKey());
        $this->assertSame('privateKeyPassphrase', $this->subject->getPrivateKeyPassphrase());
    }
}
