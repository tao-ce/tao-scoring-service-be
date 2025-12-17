<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2023 (original work) Open Assessment Technologies SA;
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

class DeleteResponseHandlerActionTest extends WebTestCase
{
    use DatabaseTestingTrait;
    use EnvironmentManagementTokenTestingTrait;
    use FixtureReferenceResolverTrait;
    use ErrorResponseTestingTrait;

    private const API_ENDPOINT = '/api/v1/response-handlers/%d';
    private const SCOPE = 'response-handlers:manage';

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
        $response = $this->makeRequest(1, null, [self::SCOPE]);

        $this->assertStringStartsWith('Bearer', $response->headers->get('www-authenticate'));
        $this->assertEquals(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testItThrowsExceptionOnRequestHavingWrongScope(): void
    {
        $response = $this->makeRequest(1, 'tenant-1', ['wrong:scope']);

        $this->assertStringStartsWith('Bearer', $response->headers->get('www-authenticate'));
        $this->assertEquals(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testItThrowsExceptionIfTargetResponseHandlerDoesNotExist(): void
    {

        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));

        $response = $this->makeRequest(777);

        $this->assertNotFoundError($response, 'Response handler with ID `777` does not exist');

        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));
    }

    /**
     * @dataProvider deleteResponseHandlerDataProvider
     */
    public function testItCanDeleteDeliveryBasedResponseHandler(?string $deliveryRef, string $tenantId): void
    {
        $delivery = $deliveryRef ? $this->getDeliveryByReference($deliveryRef) : null;

        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant($tenantId));

        $subject = $this->responseHandlerRepository->findByDeliveryAndTenant($delivery, $tenantId);

        $response = $this->makeRequest($subject->getId());
        self::assertSame(Response::HTTP_NO_CONTENT, $response->getStatusCode());
        self::assertEmpty($response->getContent());

        self::assertCount(1, $this->responseHandlerRepository->findAllByTenant($tenantId));
    }

    public function deleteResponseHandlerDataProvider(): array
    {
        return [
            'default-response-handler' => [null, 'tenant-1'],
            'delivery-based-response-handler' => [DeliveryFixture::DELIVERY_1_REF, 'tenant-1']
        ];
    }

    public function testItThrowsExceptionIfTargetDefaultResponseHandlerIsInUse(): void
    {
        $this->createDeliveryExecutions(5, DeliveryFixture::DELIVERY_2_REF);

        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));

        $subject = $this->responseHandlerRepository->findByDeliveryAndTenant(null, 'tenant-1');

        $response = $this->makeRequest($subject->getId());
        $this->assertConflictError($response, 'Default response handler is currently in use by 1 delivery(-ies)');

        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));
    }

    public function testItThrowsExceptionIfTargetDeliveryBasedResponseHandlerIsInUse(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveryFixture::DELIVERY_1_REF);

        $this->createDeliveryExecutions(5, DeliveryFixture::DELIVERY_1_REF);

        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));

        $subject = $this->responseHandlerRepository->findByDeliveryAndTenant($delivery, 'tenant-1');

        $response = $this->makeRequest($subject->getId());
        $this->assertConflictError(
            $response,
            sprintf('Response handler for delivery with ID `%s` is in use', $delivery->getTaoIdentifier())
        );

        self::assertCount(2, $this->responseHandlerRepository->findAllByTenant('tenant-1'));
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
            Request::METHOD_DELETE,
            sprintf(self::API_ENDPOINT, $id),
            [],
            [],
            $headers
        );

        return $this->client->getResponse();
    }
}
