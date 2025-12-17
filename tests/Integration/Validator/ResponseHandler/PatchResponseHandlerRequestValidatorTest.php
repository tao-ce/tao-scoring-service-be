<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Validator\ResponseHandler;

use App\Validator\Exception\RequestValidationException;
use App\Validator\ResponseHandler\PatchResponseHandlerRequestValidator;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class PatchResponseHandlerRequestValidatorTest extends KernelTestCase
{
    private const VALID_PROCESSING_RULES = [
        [
            'engine' => 'validEngine',
            'schedule' => null,
        ]
    ];

    private const PARAM_PROCESSING_RULES = 'processingRules';

    private PatchResponseHandlerRequestValidator $subject;

    protected function setUp(): void
    {
        static::bootKernel();

        $this->subject = new PatchResponseHandlerRequestValidator(
            static::getContainer()->get(ValidatorInterface::class)
        );
    }

    public function testItPassesOnValidPayload(): void
    {
        $payload = [
            self::PARAM_PROCESSING_RULES => self::VALID_PROCESSING_RULES
        ];

        $result = $this->subject->getValidatedRequestParameters($this->createRequest($payload));

        self::assertSame($payload, $result);
    }

    /**
     * @dataProvider invalidPayloadDataProvider
     */
    public function testItThrowsExceptionOnInvalidPayload(array $payload, string $expectedMessage): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->subject->getValidatedRequestParameters(
            $this->createRequest($payload)
        );
    }

    public function invalidPayloadDataProvider(): array
    {
        return [
            'missing-processing-rules' => [
                [],
                '[processingRules]: This field is missing.'
            ],
            'empty-processing-rules' => [
                [
                    self::PARAM_PROCESSING_RULES => []
                ],
                '[processingRules]: This value should not be blank'
            ],
            'wrong-type-processing-rules' => [
                [
                    self::PARAM_PROCESSING_RULES => 1
                ],
                '[processingRules]: This value should be of type array'
            ],
            'duplicate-processing-rules' => [
                [
                    self::PARAM_PROCESSING_RULES => [
                        ['engine' => 'duplicateEngine'],
                        ['engine' => 'duplicateEngine']
                    ]
                ],
                '[processingRules]: Engine configuration duplicate'
            ]
        ];
    }

    private function createRequest(array $payload): Request
    {
        return new Request([], [], [], [], [], [], json_encode($payload));
    }
}
