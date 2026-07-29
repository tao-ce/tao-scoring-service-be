<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Serializer;

use App\Messenger\Message\DataPolicy\DataPolicyMessageInterface;
use App\Messenger\Message\DataPolicy\FullRemovalCheckRequestMessage;
use App\Messenger\Message\DataPolicy\RemovalRequestMessage;
use Symfony\Component\Messenger\Stamp\TransportMessageIdStamp;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\MessageDecodingFailedException;
use Symfony\Component\Messenger\Transport\Serialization\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Pub/Sub payload is "double wrapped":
 * - outer JSON object with {headers, body}
 * - inner body is a JSON string.
 */
final class DataPolicyRequestMessageSerializer implements SerializerInterface
{
    public function __construct(
        private readonly ValidatorInterface $validator,
    ) {}

    public function decode(array $encodedEnvelope): Envelope
    {
        if (!array_key_exists('body', $encodedEnvelope)) {
            throw new MessageDecodingFailedException('Missing "body" key in encoded envelope.');
        }

        $body = $encodedEnvelope['body'];

        if (!is_string($body)) {
            throw new MessageDecodingFailedException('Invalid "body": expected JSON string.');
        }

        $decodedBody = json_decode($body, true);
        if (!is_array($decodedBody)) {
            throw new MessageDecodingFailedException(sprintf(
                'Invalid JSON in "body": %s',
                json_last_error_msg()
            ));
        }

        $body = $decodedBody;

        $headers = $encodedEnvelope['headers'] ?? [];
        $type = is_array($headers) ? ($headers['type'] ?? '') : '';

        $message = match ($type) {
            'data-policy-removal-topic' => RemovalRequestMessage::fromArray($body),
            'data-policy-full-removal-check-topic' => FullRemovalCheckRequestMessage::fromArray($body),
            default => $this->fallbackMessage($body),
        };

        $violations = $this->validator->validate($message);

        if ($violations->count() > 0) {
            $messages = [];

            foreach ($violations as $violation) {
                $messages[] = sprintf('%s: %s', $violation->getPropertyPath(), $violation->getMessage());
            }

            throw new MessageDecodingFailedException(
                sprintf('Failed to decode data policy request message: %s', implode(', ', $messages))
            );
        }

        return new Envelope($message);
    }

    public function encode(Envelope $envelope): array
    {
        $message = $envelope->getMessage();

        $headers = [];

        // Preserve original Pub/Sub topic type when possible so decode() can route correctly.
        if ($message instanceof RemovalRequestMessage) {
            $headers['type'] = 'data-policy-removal-topic';
        } elseif ($message instanceof FullRemovalCheckRequestMessage) {
            $headers['type'] = 'data-policy-full-removal-check-topic';
        } elseif ($message instanceof DataPolicyMessageInterface) {
            // Fallback for other data policy messages (e.g. confirmations)
            $headers['type'] = $message::class;
        } else {
            $headers['type'] = $message::class;
        }

        // Keep some useful metadata for troubleshooting/recovery
        $headers['class'] = $message::class;
        $headers['timestamp'] = (string) time();

        if ($stamp = $envelope->last(TransportMessageIdStamp::class)) {
            $headers['message_id'] = $stamp->getId();
        }

        if ($stamp = $envelope->last(ReceivedStamp::class)) {
            $headers['received_transport'] = $stamp->getTransportName();
        }

        // Body is expected by decode() to be a JSON string containing the actual payload.
        // The simplest compatible approach is to JSON-encode the public properties.
        $payload = get_object_vars($message);

        return [
            'headers' => $headers,
            'body' => json_encode($payload, JSON_THROW_ON_ERROR),
        ];
    }


    /**
     * If header is missing/misconfigured, try to infer based on payload shape.
     */
    private function fallbackMessage(array $body): object
    {
        if (array_key_exists('metadata', $body) || array_key_exists('uniqueId', $body)) {
            return RemovalRequestMessage::fromArray($body);
        }

        return FullRemovalCheckRequestMessage::fromArray($body);
    }
}
