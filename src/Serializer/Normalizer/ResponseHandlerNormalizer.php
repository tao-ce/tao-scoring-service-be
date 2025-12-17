<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Serializer\Normalizer;

use App\Domain\Entity\ResponseHandler;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class ResponseHandlerNormalizer implements NormalizerInterface
{
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof ResponseHandler;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            ResponseHandler::class => true
        ];
    }

    /**
     * @param ResponseHandler $object
     */
    public function normalize($object, string $format = null, array $context = []): array
    {
        $delivery = $object->getDelivery();

        return [
            'id' => $object->getId(),
            'deliveryId' => $delivery ? $delivery->getTaoIdentifier() : ResponseHandler::MATCH_ALL_PATTERN,
            'processingRules' => $object->getProcessingRules()
        ];
    }
}
