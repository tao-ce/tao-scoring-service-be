<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Message\Event;

use App\Domain\Message\AbstractTenantAwareMessage;
use App\Event\Exception\EventHandlingException;

/**
 * @todo remove this class when TAO and Deliver related changes are ready in MS-2349
 */
abstract class DeliveryExecutionFinishedEvent extends AbstractTenantAwareMessage
{
    public const PAYLOAD_KEY_DELIVERY_ID = 'deliveryId';
    public const PAYLOAD_KEY_DELIVERY_EXECUTION_ID = 'deliveryExecutionId';
    public const PAYLOAD_KEY_TEST_TAKER_ID = 'testTakerId';
    public const PAYLOAD_KEY_TEST_TAKER_GROUP_IDS = 'testTakerGroupIds';
    public const PAYLOAD_CLIENT_ID = 'clientId';
    public const PAYLOAD_ORIGINAL_ISSUER = 'originalIssuer';
    public const PAYLOAD_AGS = 'ags';

    /** @var string[] */
    private array $testTakerGroupIds;
    private string $deliveryId;
    private string $deliveryExecutionId;
    private string $testTakerId;
    private ?string $clientId;
    private ?string $originalIssuer;
    private array $ags;

    public function __construct(string $tenantId, array $payload)
    {
        parent::__construct($tenantId);

        $this->processPayload($payload);
    }

    private function processPayload(array $payload): void
    {
        $this->processStringKeys($payload);
        $this->processArrayKeys($payload);
        sort($this->testTakerGroupIds, SORT_STRING);

        // Optional keys
        $this->clientId = $payload[self::PAYLOAD_CLIENT_ID] ?? null;
        $this->originalIssuer = $payload[self::PAYLOAD_ORIGINAL_ISSUER] ?? null;
        $this->ags = $payload[self::PAYLOAD_AGS] ?? [];
    }

    private function processStringKeys(array $payload): void
    {
        $stringKeys = [
            self::PAYLOAD_KEY_DELIVERY_ID,
            self::PAYLOAD_KEY_DELIVERY_EXECUTION_ID,
            self::PAYLOAD_KEY_TEST_TAKER_ID,
        ];

        foreach ($stringKeys as $key) {
            if (empty($payload[$key])) {
                throw EventHandlingException::missingOrEmptyMessagePayloadProperty($key);
            }

            $this->{$key} = $payload[$key];
        }
    }

    private function processArrayKeys($payload): void
    {
        $arrKeys = [
            self::PAYLOAD_KEY_TEST_TAKER_GROUP_IDS,
        ];

        foreach ($arrKeys as $key) {
            if (!isset($payload[$key]) || !is_array($payload[$key])) {
                throw new EventHandlingException(sprintf('Payload key "%s" should be an array', $key));
            }

            $this->{$key} = $payload[$key];
        }
    }

    public function getTaoDeliveryId(): string
    {
        return $this->deliveryId;
    }

    public function getTaoIdentifier(): string
    {
        return $this->deliveryExecutionId;
    }

    public function getTaoTestTakerIdentifier(): string
    {
        return $this->testTakerId;
    }

    public function getTaoTestTakerGroupIdentifier(): ?string
    {
        return $this->testTakerGroupIds ? current($this->testTakerGroupIds) : null;
    }

    public function getClientId(): ?string
    {
        return $this->clientId;
    }

    public function getOriginalIssuer(): ?string
    {
        return $this->originalIssuer;
    }

    public function getAgs(): array
    {
        return $this->ags;
    }
}
