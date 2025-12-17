<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Message\Event;

use App\Domain\Message\AbstractTenantAwareMessage;
use App\Event\Exception\EventHandlingException;

/**
 * @todo remove this class when TAO and Deliver related changes are ready in MS-2349
 */
final class SolarDeliveryPublishedEvent extends AbstractTenantAwareMessage implements DeliveryPublishedEventInterface
{
    public const EVENT_NAME = 'SolarDeliveryPublished';

    private const PAYLOAD_PARAM_SOLAR_DELIVERY_ID = 'solarDeliveryId';
    private const PAYLOAD_PARAM_TEST_ID = 'testId';
    private const PAYLOAD_PARAM_BUCKET_FILE_PATH = 'bucketFilePath';

    private string $solarDeliveryId;
    private string $testId;
    private string $bucketFilePath;

    public function __construct(string $tenantId, array $payload)
    {
        parent::__construct($tenantId);

        $this->processPayload($payload);
    }

    private function processPayload(array $payload): void
    {
        $keys = [
            self::PAYLOAD_PARAM_SOLAR_DELIVERY_ID,
            self::PAYLOAD_PARAM_TEST_ID,
            self::PAYLOAD_PARAM_BUCKET_FILE_PATH,
        ];

        foreach ($keys as $key) {
            if (empty($payload[$key])) {
                throw EventHandlingException::missingOrEmptyMessagePayloadProperty($key);
            }

            $this->{$key} = $payload[$key];
        }
    }

    public function getDeliveryId(): string
    {
        return $this->solarDeliveryId;
    }

    public function getTestId(): string
    {
        return $this->testId;
    }

    public function getBucketFilePath(): string
    {
        return $this->bucketFilePath;
    }
}
