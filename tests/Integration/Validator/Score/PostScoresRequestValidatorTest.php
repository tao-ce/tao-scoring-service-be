<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Validator\Score;

use App\Validator\Exception\RequestValidationException;
use App\Validator\Score\PostScoresRequestValidator;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class PostScoresRequestValidatorTest extends KernelTestCase
{
    private const PARAM_TENANT_ID = 'tenantId';
    private const PARAM_ITEM_ID = 'itemId';
    private const PARAM_DELIVERY_ID = 'deliveryId';
    private const PARAM_DELIVERY_EXECUTION_ID = 'deliveryExecutionId';
    private const PARAM_OUTCOME_DECLARATIONS = 'outcomeDeclarations';
    private const PARAM_OUTCOME_DECLARATION_ID = 'outcomeDeclarationId';
    private const PARAM_SCORE = 'score';
    private const PARAM_SCORES = 'scores';

    /** @var PostScoresRequestValidator */
    private $subject;

    protected function setUp(): void
    {
        static::bootKernel();

        $this->subject = new PostScoresRequestValidator(
            static::getContainer()->get(ValidatorInterface::class)
        );
    }

    public function testItThrowsExceptionIfItemIdIsMissing(): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('[scores][0][itemId]: This field is missing');

        $this->subject->getValidatedRequestParameters(
            $this->createRequest(
                [
                    self::PARAM_TENANT_ID => 'tenant-1',
                    self::PARAM_SCORES => [
                        [
                            self::PARAM_DELIVERY_ID => 'bar',
                            self::PARAM_DELIVERY_EXECUTION_ID => 'baz',
                            self::PARAM_OUTCOME_DECLARATIONS => [
                                [
                                    self::PARAM_OUTCOME_DECLARATION_ID => 'foo',
                                    self::PARAM_SCORE => 1,
                                ],
                            ],
                        ],
                    ],
                ]
            )
        );
    }

    public function testItThrowsExceptionIfDeliveryIdIsMissing(): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('[scores][0][deliveryId]: This field is missing');

        $this->subject->getValidatedRequestParameters(
            $this->createRequest(
                [
                    self::PARAM_TENANT_ID => 'tenant-1',
                    self::PARAM_SCORES => [
                        [
                            self::PARAM_ITEM_ID => 'foo',
                            self::PARAM_DELIVERY_EXECUTION_ID => 'baz',
                            self::PARAM_OUTCOME_DECLARATIONS => [
                                [
                                    self::PARAM_OUTCOME_DECLARATION_ID => 'foo',
                                    self::PARAM_SCORE => 1,
                                ],
                            ],
                        ],
                    ],
                ]
            )
        );
    }

    public function testItThrowsExceptionIfDeliveryExecutionIdIsMissing(): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('[scores][0][deliveryExecutionId]: This field is missing');

        $this->subject->getValidatedRequestParameters(
            $this->createRequest(
                [
                    self::PARAM_TENANT_ID => 'tenant-1',
                    self::PARAM_SCORES => [
                        [
                            self::PARAM_ITEM_ID => 'foo',
                            self::PARAM_DELIVERY_ID => 'bar',
                            self::PARAM_OUTCOME_DECLARATIONS => [
                                [
                                    self::PARAM_OUTCOME_DECLARATION_ID => 'foo',
                                    self::PARAM_SCORE => 1,
                                ],
                            ],
                        ],
                    ],
                ]
            )
        );
    }

    public function testItThrowsExceptionIfOutcomeDeclarationsAreMissing(): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('[scores][0][outcomeDeclarations]: This field is missing');

        $this->subject->getValidatedRequestParameters(
            $this->createRequest(
                [
                    self::PARAM_TENANT_ID => 'tenant-1',
                    self::PARAM_SCORES => [
                        [
                            self::PARAM_ITEM_ID => 'foo',
                            self::PARAM_DELIVERY_ID => 'bar',
                            self::PARAM_DELIVERY_EXECUTION_ID => 'baz',
                        ],
                    ],
                ]
            )
        );
    }

    public function testItThrowsExceptionIfOutcomeDeclarationsAreInvalid(): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('[scores][0][outcomeDeclarations]: This value should be of type iterable');

        $this->subject->getValidatedRequestParameters(
            $this->createRequest(
                [
                    self::PARAM_TENANT_ID => 'tenant-1',
                    self::PARAM_SCORES => [
                        [
                            self::PARAM_ITEM_ID => 'foo',
                            self::PARAM_DELIVERY_ID => 'bar',
                            self::PARAM_DELIVERY_EXECUTION_ID => 'baz',
                            self::PARAM_OUTCOME_DECLARATIONS => 'qux',
                        ],
                    ],
                ]
            )
        );
    }

    public function testItThrowsExceptionIfOutcomeDeclarationIdIsMissing(): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage(
            '[scores][0][outcomeDeclarations][0][outcomeDeclarationId]: This field is missing'
        );

        $this->subject->getValidatedRequestParameters(
            $this->createRequest(
                [
                    self::PARAM_TENANT_ID => 'tenant-1',
                    self::PARAM_SCORES => [
                        [
                            self::PARAM_ITEM_ID => 'foo',
                            self::PARAM_DELIVERY_ID => 'bar',
                            self::PARAM_DELIVERY_EXECUTION_ID => 'baz',
                            self::PARAM_OUTCOME_DECLARATIONS => [
                                [
                                    self::PARAM_SCORE => 1,
                                ],
                            ],
                        ],
                    ],
                ]
            )
        );
    }

    public function testItThrowsExceptionIfScoreIsMissing(): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('[scores][0][outcomeDeclarations][0][score]: This field is missing');

        $this->subject->getValidatedRequestParameters(
            $this->createRequest(
                [
                    self::PARAM_TENANT_ID => 'tenant-1',
                    self::PARAM_SCORES => [
                        [
                            self::PARAM_ITEM_ID => 'foo',
                            self::PARAM_DELIVERY_ID => 'bar',
                            self::PARAM_DELIVERY_EXECUTION_ID => 'baz',
                            self::PARAM_OUTCOME_DECLARATIONS => [
                                [
                                    self::PARAM_OUTCOME_DECLARATION_ID => 'foo',
                                ],
                            ],
                        ],
                    ],
                ]
            )
        );
    }

    public function testItThrowsExceptionIfScoreIsInvalid(): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage(
            '[scores][0][outcomeDeclarations][0][score]: This value should be of type integer'
        );

        $this->subject->getValidatedRequestParameters(
            $this->createRequest(
                [
                    self::PARAM_TENANT_ID => 'tenant-1',
                    self::PARAM_SCORES => [
                        [
                            self::PARAM_ITEM_ID => 'foo',
                            self::PARAM_DELIVERY_ID => 'bar',
                            self::PARAM_DELIVERY_EXECUTION_ID => 'baz',
                            self::PARAM_OUTCOME_DECLARATIONS => [
                                [
                                    self::PARAM_SCORE => 'foo',
                                ],
                            ],
                        ],
                    ],
                ]
            )
        );
    }

    private function createRequest(array $requestBody): Request
    {
        return new Request([], [], [], [], [], [], json_encode($requestBody));
    }
}
