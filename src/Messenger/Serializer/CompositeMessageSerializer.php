<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Serializer;

use OAT\Bundle\GraderMessengerBridgeBundle\Messenger\Serializer\GraderMessengerSerializer;
use OAT\Library\GraderMessengerBridge\Message\SerializableMessage;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\Serialization\SerializerInterface;

/**
 * Composite serializer that handles both grader messages (using GraderMessengerSerializer)
 * and non-grader messages (using the default Symfony serializer).
 *
 * Used for:
 * - The failures transport (to decode failed messages of any type)
 * - The WorkerPubSubCommand (to decode messages from any Pub/Sub subscription)
 */
final class CompositeMessageSerializer implements SerializerInterface
{
    private const GRADER_MESSAGE_NAMESPACE = 'OAT\\Library\\GraderMessengerBridge\\';

    public function __construct(
        private readonly GraderMessengerSerializer $graderSerializer,
        private readonly SerializerInterface $defaultSerializer,
    ) {
    }

    public function decode(array $encodedEnvelope): Envelope
    {
        if ($this->isGraderMessage($encodedEnvelope)) {
            return $this->graderSerializer->decode($encodedEnvelope);
        }

        return $this->defaultSerializer->decode($encodedEnvelope);
    }

    public function encode(Envelope $envelope): array
    {
        $message = $envelope->getMessage();

        if ($message instanceof SerializableMessage) {
            return $this->graderSerializer->encode($envelope);
        }

        return $this->defaultSerializer->encode($envelope);
    }

    private function isGraderMessage(array $encodedEnvelope): bool
    {
        $headers = $encodedEnvelope['headers'] ?? [];
        $type = $headers['type'] ?? '';

        return str_starts_with($type, self::GRADER_MESSAGE_NAMESPACE);
    }
}
