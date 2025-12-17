<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Gateway\Payload;

use App\Gateway\Payload\PayloadResponseTransformer;
use PHPUnit\Framework\TestCase;

final class PayloadResponseTransformerTest extends TestCase
{
    /**
     * @dataProvider payloadDataProvider
     */
    public function testTransform(array $payload, array $expectedPayload): void
    {
        self::assertSame(
            $expectedPayload,
            (new PayloadResponseTransformer())->transform($payload)
        );
    }

    public function payloadDataProvider(): array
    {
        return [
            'without-responses' => [
                ['data' => 'data'],
                ['data' => 'data'],
            ],
            'with-empty-responses' => [
                [
                    'data' => 'data',
                    'responses' => ['item-1' => null, 'item-2' => []],
                ],
                [
                    'data' => 'data',
                    'responses' => [],
                ],
            ],
            'with-long-responses' => [
                [
                    'data' => 'data',
                    'responses' => [
                        'item-1' => [
                            'RESPONSE' => 'true',
                            'RESPONSE_1' => 'text/plain,base64,UmVzcG9uc2UgVGV4dCBJbnRlcmFjdGlvbiAtIEl0ZW0gMQ==',
                        ],
                        'item-2' => [
                            'RESPONSE' => 'Response Text Interaction - Item 2 - One',
                            'RESPONSE_1' => 'text/plain,base64,UmVzcG9uc2UgVGV4dCBJbnRlcmFjdGlvbiAtIEl0ZW0gMiAtIFR3bwpSZXNwb25zZSBUZXh0IEludGVyYWN0aW9uIC0gSXRlbSAyIC0gVHdvClJlc3BvbnNlIFRleHQgSW50ZXJhY3Rpb24gLSBJdGVtIDIgLSBUd28KUmVzcG9uc2UgVGV4dCBJbnRlcmFjdGlvbiAtIEl0ZW0gMiAtIFR3bwpSZXNwb25zZSBUZXh0IEludGVyYWN0aW9uIC0gSXRlbSAyIC0gVHdvClJlc3BvbnNlIFRleHQgSW50ZXJhY3Rpb24gLSBJdGVtIDIgLSBUd28KUmVzcG9uc2UgVGV4dCBJbnRlcmFjdGlvbiAtIEl0ZW0gMiAtIFR3bwpSZXNwb25zZSBUZXh0IEludGVyYWN0aW9uIC0gSXRlbSAyIC0gVHdvClJlc3BvbnNlIFRleHQgSW50ZXJhY3Rpb24gLSBJdGVtIDIgLSBUd28KUmVzcG9uc2UgVGV4dCBJbnRlcmFjdGlvbiAtIEl0ZW0gMiAtIFR3bwpSZXNwb25zZSBUZXh0IEludGVyYWN0aW9uIC0gSXRlbSAyIC0gVHdvClJlc3BvbnNlIFRleHQgSW50ZXJhY3Rpb24gLSBJdGVtIDIgLSBUd28=',
                        ],
                    ],
                ],
                [
                    'data' => 'data',
                    'responses' => [
                        'item-1' => [
                            'RESPONSE' => 'true',
                            'RESPONSE_1' => 'text/plain,base64,UmVzcG9uc2UgVGV4dCBJbnRlcmFjdGlvbiAtIEl0ZW0gMQ==',
                        ],
                        'item-2' => [
                            'RESPONSE' => 'Response Text Interaction - Item 2 - One',
                            'RESPONSE_1' => 'text/plain,base64,UmVzcG9uc2UgVGV4dCBJbnRlcmFjdGlvbiAtIEl0ZW0gMiAtIFR3bwpSZXNwb25zZSBUZXh0IEludGVyYW...',
                        ],
                    ],
                ],
            ],
        ];
    }
}
