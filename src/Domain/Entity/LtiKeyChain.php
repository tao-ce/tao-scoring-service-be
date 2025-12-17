<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

class LtiKeyChain
{
    private string $id;
    private string $keySetName;
    private string $publicKey;
    private string $privateKey;
    private string $privateKeyPassphrase;

    public function __construct(
        string $id,
        string $keySetName,
        string $publicKey,
        string $privateKey,
        string $privateKeyPassphrase
    ) {
        $this->id = $id;
        $this->keySetName = $keySetName;
        $this->publicKey = $publicKey;
        $this->privateKey = $privateKey;
        $this->privateKeyPassphrase = $privateKeyPassphrase;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getKeySetName(): string
    {
        return $this->keySetName;
    }

    public function getPublicKey(): string
    {
        return $this->publicKey;
    }

    public function getPrivateKey(): string
    {
        return $this->privateKey;
    }

    public function getPrivateKeyPassphrase(): string
    {
        return $this->privateKeyPassphrase;
    }
}
