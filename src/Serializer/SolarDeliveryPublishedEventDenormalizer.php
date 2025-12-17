<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Serializer;

use App\Domain\Message\Event\SolarDeliveryPublishedEvent;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class SolarDeliveryPublishedEventDenormalizer implements DenormalizerInterface
{
    public function denormalize(
        $data,
        string $type,
        string $format = null,
        array $context = []
    ): SolarDeliveryPublishedEvent {
        return new SolarDeliveryPublishedEvent(
            $data['tenantId'],
            [
                'solarDeliveryId' => $data['deliveryId'],
                'testId' => $data['testId'],
                'bucketFilePath' => $data['bucketFilePath'],
            ]
        );
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            'array' => true
        ];
    }

    public function supportsDenormalization($data, string $type, string $format = null, array $context = [])
    {
        if (!is_array($data)) {
            return false;
        }

        return array_key_exists('tenantId', $data)
            && array_key_exists('deliveryId', $data)
            && array_key_exists('testId', $data)
            && array_key_exists('bucketFilePath', $data)
            && $type === SolarDeliveryPublishedEvent::class;
    }
}
