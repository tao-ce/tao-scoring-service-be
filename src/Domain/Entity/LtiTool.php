<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

class LtiTool
{
    private string $id;
    private string $name;
    private string $audience;
    private string $oidcInitiationUrl;
    private string $launchUrl;
    private string $deepLinkingUrl;

    public function __construct(
        string $id,
        string $name,
        string $audience,
        string $oidcInitiationUrl,
        string $launchUrl,
        string $deepLinkingUrl
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->audience = $audience;
        $this->oidcInitiationUrl = $oidcInitiationUrl;
        $this->launchUrl = $launchUrl;
        $this->deepLinkingUrl = $deepLinkingUrl;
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

    public function getOidcInitiationUrl(): string
    {
        return $this->oidcInitiationUrl;
    }

    public function getLaunchUrl(): string
    {
        return $this->launchUrl;
    }

    public function getDeepLinkingUrl(): string
    {
        return $this->deepLinkingUrl;
    }
}
