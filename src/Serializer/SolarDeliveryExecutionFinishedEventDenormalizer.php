<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Serializer;

use App\Domain\Message\Event\SolarDeliveryExecutionFinishedEvent;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class SolarDeliveryExecutionFinishedEventDenormalizer implements DenormalizerInterface
{
    public function denormalize(
        $data,
        string $type,
        string $format = null,
        array $context = []
    ): SolarDeliveryExecutionFinishedEvent {
        return new SolarDeliveryExecutionFinishedEvent(
            $data['tenantId'],
            [
                SolarDeliveryExecutionFinishedEvent::PAYLOAD_KEY_DELIVERY_ID => $data['taoDeliveryId'],
                SolarDeliveryExecutionFinishedEvent::PAYLOAD_KEY_DELIVERY_EXECUTION_ID => $data['taoIdentifier'],
                SolarDeliveryExecutionFinishedEvent::PAYLOAD_KEY_TEST_TAKER_ID => $data['taoTestTakerIdentifier'],
                SolarDeliveryExecutionFinishedEvent::PAYLOAD_KEY_TEST_TAKER_GROUP_IDS => (array) $data['taoTestTakerGroupIdentifier'],
                SolarDeliveryExecutionFinishedEvent::PAYLOAD_CLIENT_ID => $data['clientId'] ?? null,
                SolarDeliveryExecutionFinishedEvent::PAYLOAD_ORIGINAL_ISSUER => $data['originalIssuer'] ?? null,
                SolarDeliveryExecutionFinishedEvent::PAYLOAD_AGS => (array) ($data['ags'] ?? []),
            ]
        );
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            'array' => true
        ];
    }

    public function supportsDenormalization($data, string $type, string $format = null, array $context = []): bool
    {
        if (!is_array($data)) {
            return false;
        }

        return array_key_exists('tenantId', $data)
            && array_key_exists('taoDeliveryId', $data)
            && array_key_exists('taoIdentifier', $data)
            && array_key_exists('taoTestTakerIdentifier', $data)
            && array_key_exists('taoTestTakerGroupIdentifier', $data)
            && $type === SolarDeliveryExecutionFinishedEvent::class;
    }
}
