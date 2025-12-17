<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Gateway\Payload;

class PayloadResponseTransformer
{
    private const KEY_RESPONSES = 'responses';
    private const RESPONSE_LIMIT = 100;

    public function transform(array $payload): array
    {
        if (!$this->validatePayload($payload)) {
            return $payload;
        }

        $responsesTransformed = [];
        foreach ($payload[self::KEY_RESPONSES] as $itemIdentifier => $responses) {
            if (empty($responses)) {
                continue;
            }

            $responsesTransformed[$itemIdentifier] = $this->transformResponses($responses);
        }

        $payload[self::KEY_RESPONSES] = $responsesTransformed;

        return $payload;
    }

    private function transformResponses(array $responses): array
    {
        $responsesTransformed = [];
        foreach ($responses as $responseIdentifier => $response) {
            $responsesTransformed[$responseIdentifier] = $this->transformResponse($response);
        }

        return $responsesTransformed;
    }

    private function validatePayload(array $payload): bool
    {
        if (!isset($payload[self::KEY_RESPONSES])) {
            return false;
        }

        return 0 !== count($payload[self::KEY_RESPONSES]);
    }

    private function transformResponse(string $response): string
    {
        if (strlen($response) > self::RESPONSE_LIMIT) {
            return sprintf(
                '%s...',
                substr($response, 0, self::RESPONSE_LIMIT)
            );
        }

        return $response;
    }
}
