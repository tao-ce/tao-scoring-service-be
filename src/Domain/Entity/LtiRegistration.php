<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

class LtiRegistration
{
    private string $id;
    private string $clientId;
    private array $deploymentIds;
    private string $platformJwksUrl;
    private string $toolJwksUrl;
    private ?LtiKeyChain $platformKeyChain;
    private ?LtiKeyChain $toolKeyChain;
    private LtiTool $ltiTool;
    private LtiPlatform $ltiPlatform;

    public function __construct(
        string $id,
        string $clientId,
        array $deploymentIds,
        string $platformJwksUrl,
        string $toolJwksUrl,
        ?LtiKeyChain $platformKeyChain,
        ?LtiKeyChain $toolKeyChain,
        LtiTool $ltiTool,
        LtiPlatform $ltiPlatform
    ) {
        $this->id = $id;
        $this->clientId = $clientId;
        $this->deploymentIds = $deploymentIds;
        $this->platformJwksUrl = $platformJwksUrl;
        $this->toolJwksUrl = $toolJwksUrl;
        $this->platformKeyChain = $platformKeyChain;
        $this->toolKeyChain = $toolKeyChain;
        $this->ltiTool = $ltiTool;
        $this->ltiPlatform = $ltiPlatform;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getClientId(): string
    {
        return $this->clientId;
    }

    public function getDeploymentIds(): array
    {
        return $this->deploymentIds;
    }

    public function getPlatformJwksUrl(): string
    {
        return $this->platformJwksUrl;
    }

    public function getToolJwksUrl(): string
    {
        return $this->toolJwksUrl;
    }

    public function getPlatformKeyChain(): ?LtiKeyChain
    {
        return $this->platformKeyChain;
    }

    public function getToolKeyChain(): ?LtiKeyChain
    {
        return $this->toolKeyChain;
    }

    public function getLtiTool(): LtiTool
    {
        return $this->ltiTool;
    }

    public function getLtiPlatform(): LtiPlatform
    {
        return $this->ltiPlatform;
    }
}
