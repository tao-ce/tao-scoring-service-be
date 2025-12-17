<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

class LtiPlatform
{
    private string $id;
    private string $name;
    private string $audience;
    private string $oidcAuthenticationUrl;
    private string $oAuth2AccessTokenUrl;

    public function __construct(
        string $id,
        string $name,
        string $audience,
        string $oidcAuthenticationUrl,
        string $oAuth2AccessTokenUrl
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->audience = $audience;
        $this->oidcAuthenticationUrl = $oidcAuthenticationUrl;
        $this->oAuth2AccessTokenUrl = $oAuth2AccessTokenUrl;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getAudience(): string
    {
        return $this->audience;
    }

    public function getOidcAuthenticationUrl(): string
    {
        return $this->oidcAuthenticationUrl;
    }

    public function getOAuth2AccessTokenUrl(): string
    {
        return $this->oAuth2AccessTokenUrl;
    }
}
