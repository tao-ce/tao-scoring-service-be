<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service;

use Carbon\Carbon;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use OAT\Bundle\OAuth2Bundle\Entity\AccessToken;
use OAT\Bundle\OAuth2Bundle\Security\Factory\ConfigurationFactory;

class OAuth2AccessTokenFactory
{
    /** @var ConfigurationFactory */
    private $configurationFactory;

    public function __construct(
        ConfigurationFactory $configurationFactory
    ) {
        $this->configurationFactory = $configurationFactory;
    }

    public function createToken(string $tenantId, array $scopeIds, int $ttl): AccessToken
    {
        $client = $this->createClient($tenantId, $tenantId);
        $scopes = array_map(
            function (string $scopeId): ScopeEntityInterface {
                return $this->createScopeEntity($scopeId);
            },
            $scopeIds
        );

        $configuration = $this->configurationFactory->create();
        $token = new AccessToken(null, $client, $scopes, 'iss', uniqid('', true), $configuration);
        $token->setExpiryDateTime(Carbon::now()->addSeconds($ttl)->toImmutable());

        return $token;
    }

    private function createScopeEntity(string $identifier): ScopeEntityInterface
    {
        return new class($identifier) implements ScopeEntityInterface {
            /** @var string */
            private $identifier;

            public function __construct(string $identifier)
            {
                $this->identifier = $identifier;
            }

            public function getIdentifier(): string
            {
                return $this->identifier;
            }

            public function jsonSerialize(): string
            {
                return $this->identifier;
            }
        };
    }

    private function createClient(
        string $identifier,
        string $name = '',
        string $redirectUri = null,
        bool $isConfidential = false
    ): ClientEntityInterface {
        return new class($identifier, $name, $redirectUri, $isConfidential) implements ClientEntityInterface {
            /** @var string */
            private $identifier;

            /** @var string */
            private $name;

            /** @var string */
            private $redirectUri;

            /** @var bool */
            private $isConfidential;

            public function __construct(
                string $identifier,
                string $name = '',
                string $redirectUri = null,
                bool $isConfidential = false
            ) {
                $this->identifier = $identifier;
                $this->name = $name;
                $this->redirectUri = $redirectUri;
                $this->isConfidential = $isConfidential;
            }

            public function getIdentifier(): string
            {
                return $this->identifier;
            }

            public function getName(): string
            {
                return $this->name;
            }

            public function getRedirectUri(): ?string
            {
                return $this->redirectUri;
            }

            public function isConfidential(): bool
            {
                return $this->isConfidential;
            }
        };
    }
}
