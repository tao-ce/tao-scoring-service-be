<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\ResponseHandler;

use App\Domain\Entity\DeliveryExecution;
use App\Repository\DeliveryExecutionRepository;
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

final class PatchResponseHandlerActionTest extends WebTestCase
{
    use DatabaseTestingTrait;
    use EnvironmentManagementTokenTestingTrait;
    use FixtureReferenceResolverTrait;
    use ErrorResponseTestingTrait;

    private const API_ENDPOINT = '/api/v1/response-handlers/%d';
    private const SCOPE = 'response-handlers:manage';
    private const DEFAULT_PROCESSING_RULES = [
        [
            'engine' => 'manual',
            'schedule' => '* * * * *',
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

    public function testItThrowsExceptionOnUnauthorizedRequest(): void
    {
        $response = $this->makeRequest(
            1,
            ['processingRules' => self::DEFAULT_PROCESSING_RULES],
            null
        );

        $this->assertStringStartsWith('Bearer', $response->headers->get('www-authenticate'));
        $this->assertEquals(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testItThrowsExceptionOnRequestHavingWrongScope(): void
    {
        $response = $this->makeRequest(
            1,
            ['processingRules' => self::DEFAULT_PROCESSING_RULES],
            'tenant-1',
            ['wrong:scope']
        );

        $this->assertStringStartsWith('Bearer', $response->headers->get('www-authenticate'));
        $this->assertEquals(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testItThrowsExceptionIfTargetResponseHandlerDoesNotExist(): void
    {

        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));

        $response = $this->makeRequest(777, ['processingRules' => self::DEFAULT_PROCESSING_RULES]);

        $this->assertNotFoundError($response, 'Response handler with ID `777` does not exist');

        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));
    }

    public function testItThrowsExceptionIfTargetDefaultResponseHandlerIsInUse(): void
    {

        $this->createDeliveryExecutions(5, DeliveryFixture::DELIVERY_2_REF);

        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));

        $subject = $this->responseHandlerRepository->findByDeliveryAndTenant(null, 'tenant-1');

        $response = $this->makeRequest($subject->getId(), ['processingRules' => self::DEFAULT_PROCESSING_RULES]);
        $this->assertConflictError($response, 'Default response handler is currently in use by 1 delivery(-ies)');

        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));
    }

    public function testItThrowsExceptionIfTargetDeliveryBasedResponseHandlerIsInUse(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveryFixture::DELIVERY_1_REF);

        $this->createDeliveryExecutions(5, DeliveryFixture::DELIVERY_1_REF);

        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));

        $subject = $this->responseHandlerRepository->findByDeliveryAndTenant($delivery, 'tenant-1');

        $response = $this->makeRequest($subject->getId(), ['processingRules' => self::DEFAULT_PROCESSING_RULES]);
        $this->assertConflictError(
            $response,
            sprintf('Response handler for delivery with ID `%s` is in use', $delivery->getTaoIdentifier())
        );

        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));
    }

    /**
     * @dataProvider validPayloadDataProvider
     */
    public function testItCanUpdateResponseHandler(array $payload): void
    {
        $originalSubject = $this->responseHandlerRepository->findByIdAndTenant(1, 'tenant-1');

        self::assertSame($payload['processingRules'], $originalSubject->getProcessingRules());

        $response = $this->makeRequest(1, $payload);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR)['data'];

        $matchDeliveryPattern = $originalSubject->getDelivery()
            ? $originalSubject->getDelivery()->getTaoIdentifier()
            : '*';

        self::assertSame($matchDeliveryPattern, $responseData['deliveryId']);
        self::assertSame($payload['processingRules'], $responseData['processingRules']);

        $updatedSubject = $this->responseHandlerRepository->findByIdAndTenant(1, 'tenant-1');

        self::assertEquals($updatedSubject->getDelivery(), $originalSubject->getDelivery());
        self::assertSame($payload['processingRules'], $updatedSubject->getProcessingRules());
    }

    public function validPayloadDataProvider(): array
    {
        return [
            'unchanged-processing-rules' => [
                [
                    'processingRules' => self::DEFAULT_PROCESSING_RULES
                ]
            ]

            // TODO: more payload variants should be added with extending variety of supported processing rules
        ];
    }

    /**
     * @dataProvider invalidPayloadDataProvider
     */
    public function testItThrowsExceptionOnPayloadValidationFailure(array $payload, string $expectedMessage): void
    {
        $response = $this->makeRequest(1, $payload);
        $this->assertBadRequestError($response, $expectedMessage);
    }

    public function invalidPayloadDataProvider(): array
    {
        return [
            'empty-payload' => [
                [],
                '[processingRules]: This field is missing'
            ],
            'empty-processing-rules' => [
                [
                    'processingRules' => []
                ],
                '[processingRules]: This value should not be blank'
            ],
            'empty-processing-rule' => [
                [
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
                    'processingRules' => [
                        ['engine' => 'invalidEngine', 'schedule' => '* * * * *']
                    ]
                ],
                'Response handler engine `invalidEngine` is not supported'
            ],
            'invalid-processing-rule-included' => [
                [
                    'processingRules' => array_merge(
                        self::DEFAULT_PROCESSING_RULES,
                        [['engine' => 'invalidEngine', 'schedule' => '* * * * *']]
                    )
                ],
                'Response handler engine `invalidEngine` is not supported'
            ],
            'duplicate-engine-configuration' => [
                [
                    'processingRules' => array_merge(
                        self::DEFAULT_PROCESSING_RULES,
                        self::DEFAULT_PROCESSING_RULES
                    )
                ],
                '[processingRules]: Engine configuration duplicate'
            ],
            'invalid-schedule-time' => [
                [
                    'processingRules' => [
                        ['engine' => 'manual', 'schedule' => 'time time time time time'],
                    ],
                ],
                'Response handler schedule is incorrectly formatted'
            ],
        ];
    }

    private function createDeliveryExecutions(int $num, string $deliveryRef): void
    {
        $delivery = $this->getDeliveryByReference($deliveryRef);

        $deliveryExecutionRepository = self::getContainer()->get(DeliveryExecutionRepository::class);

        for ($i = 0; $i < $num; $i++) {
            $deliveryExecution = new DeliveryExecution(
                sprintf('delivery-execution-%d', $i),
                sprintf('test-taker-%d', $i),
                'assessment-result-path',
                $delivery
            );

            $deliveryExecutionRepository->persist($deliveryExecution);
        }

        $deliveryExecutionRepository->flush();
    }

    private function makeRequest(
        int $id,
        array $payload = [],
        ?string $tenantId = 'tenant-1',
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

        $this->client->request(
            Request::METHOD_PATCH,
            sprintf(self::API_ENDPOINT, $id),
            [],
            [],
            $headers,
            json_encode($payload, JSON_THROW_ON_ERROR)
        );

        return $this->client->getResponse();
    }
}
