<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\ResponseHandler;

use App\Repository\ResponseHandlerRepository;
use App\Tests\Fixtures\DeliveryFixture;
use App\Tests\Fixtures\ResponseHandlerFixture;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\ErrorResponseTestingTrait;
use App\Tests\Traits\FixtureReferenceResolverTrait;
use OAT\Library\EnvironmentManagementClient\Trait\EnvironmentManagementTokenTestingTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class PostResponseHandlerActionTest extends WebTestCase
{
    use DatabaseTestingTrait;
    use EnvironmentManagementTokenTestingTrait;
    use FixtureReferenceResolverTrait;
    use ErrorResponseTestingTrait;

    private const API_ENDPOINT = '/api/v1/response-handlers';
    private const SCOPE = 'response-handlers:manage';
    private const DEFAULT_PROCESSING_RULES = [
        [
            'engine' => 'manual',
            'schedule' => null,
        ],
    ];

    private KernelBrowser $client;
    private ResponseHandlerRepository $responseHandlerRepository;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->setUpDatabase(static::$kernel);

        $this->addFixture(self::getContainer()->get(ResponseHandlerFixture::class));
        $this->executeFixtures();

        $this->responseHandlerRepository = self::getContainer()->get(ResponseHandlerRepository::class);
    }

    public function testItCanPostResponseHandler(): void
    {
        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));
        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-2'));

        $response = $this->makeRequest([
            'deliveryId' => DeliveryFixture::TAO_DELIVERY_IDENTIFIER_2,
            'processingRules' => self::DEFAULT_PROCESSING_RULES
        ]);

        $responseData = json_decode($response->getContent(), true)['data'];
        self::assertSame(DeliveryFixture::TAO_DELIVERY_IDENTIFIER_2, $responseData['deliveryId']);
        self::assertSame(self::DEFAULT_PROCESSING_RULES, $responseData['processingRules']);

        self::assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        self::assertCount(3, $this->responseHandlerRepository->findAllByTenant('tenant-1'));
        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-2'));
    }

    public function testItThrowsExceptionOnUnauthorizedRequest(): void
    {
        $response = $this->makeRequest([
            'deliveryId' => DeliveryFixture::TAO_DELIVERY_IDENTIFIER_2,
            'processingRules' => self::DEFAULT_PROCESSING_RULES
        ], '');

        $this->assertStringStartsWith('Bearer', $response->headers->get('www-authenticate'));
        $this->assertEquals(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testItThrowsExceptionOnRequestHavingWrongScope(): void
    {
        $response = $this->makeRequest([
            'deliveryId' => DeliveryFixture::TAO_DELIVERY_IDENTIFIER_2,
            'processingRules' => self::DEFAULT_PROCESSING_RULES
        ], 'tenant-1', ['wrong:scope']);

        $this->assertStringStartsWith('Bearer', $response->headers->get('www-authenticate'));
        $this->assertEquals(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testItThrowsErrorOnDeliveryWithGivenIdDoesNotExist(): void
    {
        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));

        $response = $this->makeRequest([
            'deliveryId' => 'non-existent',
            'processingRules' => self::DEFAULT_PROCESSING_RULES
        ]);

        $this->assertNotFoundError(
            $response,
            'Delivery with ID `non-existent` does not exist'
        );
        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));
    }

    /**
     * @dataProvider invalidPayloadDataProvider
     */
    public function testItThrowsExceptionOnPayloadValidationFailure(array $payload, string $expectedMessage): void
    {
        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));

        $response = $this->makeRequest($payload);
        $this->assertBadRequestError($response, $expectedMessage);

        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));
    }

    public function invalidPayloadDataProvider(): array
    {
        return [
            'duplicate-default-response-handler' => [
                [
                    'deliveryId' => '*',
                    'processingRules' => self::DEFAULT_PROCESSING_RULES
                ],
                'Default Response Handler already exist'
            ],
            'duplicate-response-handler-for-delivery' => [
                [
                    'deliveryId' => DeliveryFixture::TAO_DELIVERY_IDENTIFIER_1,
                    'processingRules' => self::DEFAULT_PROCESSING_RULES
                ],
                sprintf('Response Handler for delivery `%s` already exist', DeliveryFixture::TAO_DELIVERY_IDENTIFIER_1)
            ],
            'missing-deliveryId' => [
                [
                    'processingRules' => self::DEFAULT_PROCESSING_RULES
                ],
                '[deliveryId]: This field is missing'
            ],
            'empty-delivery-id' => [
                [
                    'deliveryId' => '',
                    'processingRules' => self::DEFAULT_PROCESSING_RULES
                ],
                '[deliveryId]: This value should not be blank'
            ],
            'missing-processing-rules' => [
                [
                    'deliveryId' => DeliveryFixture::TAO_DELIVERY_IDENTIFIER_2,
                ],
                '[processingRules]: This field is missing'
            ],
            'empty-processing-rules' => [
                [
                    'deliveryId' => DeliveryFixture::TAO_DELIVERY_IDENTIFIER_2,
                    'processingRules' => []
                ],
                '[processingRules]: This value should not be blank'
            ],
            'empty-processing-rule' => [
                [
                    'deliveryId' => DeliveryFixture::TAO_DELIVERY_IDENTIFIER_2,
                    'processingRules' => [[]]
                ],
                '[processingRules][0][engine]: This field is missing'
            ],
            'empty-schedule-time-processing-rule' => [
                [
                    'deliveryId' => DeliveryFixture::TAO_DELIVERY_IDENTIFIER_2,
                    'processingRules' => [['engine' => 'manual']]
                ],
                '[processingRules][0][schedule]: This field is missing'
            ],
            'invalid-processing-rule-only' => [
                [
                    'deliveryId' => DeliveryFixture::TAO_DELIVERY_IDENTIFIER_2,
                    'processingRules' => [
                        ['engine' => 'invalidEngine', 'schedule' => '* * * * *']
                    ]
                ],
                'Response handler engine `invalidEngine` is not supported'
            ],
            'invalid-processing-rule-included' => [
                [
                    'deliveryId' => DeliveryFixture::TAO_DELIVERY_IDENTIFIER_2,
                    'processingRules' => array_merge(
                        self::DEFAULT_PROCESSING_RULES,
                        [['engine' => 'invalidEngine', 'schedule' => '* * * * *']]
                    )
                ],
                'Response handler engine `invalidEngine` is not supported'
            ],
            'engine-configuration-duplicate' => [
                [
                    'deliveryId' => DeliveryFixture::TAO_DELIVERY_IDENTIFIER_2,
                    'processingRules' => array_merge(
                        self::DEFAULT_PROCESSING_RULES,
                        self::DEFAULT_PROCESSING_RULES
                    )
                ],
                '[processingRules]: Engine configuration duplicate'
            ],
            'invalid-schedule-time' => [
                [
                    'deliveryId' => DeliveryFixture::TAO_DELIVERY_IDENTIFIER_2,
                    'processingRules' => [
                        ['engine' => 'manual', 'schedule' => 'time time time time time'],
                    ],
                ],
                'Response handler schedule is incorrectly formatted'
            ],
        ];
    }


    private function makeRequest(
        array $payload = [],
        string $tenantId = 'tenant-1',
        array $scopes = [self::SCOPE]
    ): Response {
        $headers = [];

        if (!empty($tenantId)) {
            $headers['HTTP_AUTHORIZATION'] = sprintf(
                'Bearer %s',
                $this->buildAuthServerAccessToken(
                    scopes: $scopes,
                    tenantId: $tenantId,
                )->toString(),
            );
        }

        $this->client->request(Request::METHOD_POST, self::API_ENDPOINT, [], [], $headers, json_encode($payload));

        return $this->client->getResponse();
    }
}
