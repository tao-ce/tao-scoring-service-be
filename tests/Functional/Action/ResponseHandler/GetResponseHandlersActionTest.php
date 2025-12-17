<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\ResponseHandler;

use App\Domain\Entity\ResponseHandler;
use App\Tests\Fixtures\ResponseHandlerFixture;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\FixtureReferenceResolverTrait;
use OAT\Library\EnvironmentManagementClient\Trait\EnvironmentManagementTokenTestingTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class GetResponseHandlersActionTest extends WebTestCase
{
    use DatabaseTestingTrait;
    use EnvironmentManagementTokenTestingTrait;
    use FixtureReferenceResolverTrait;

    private const API_ENDPOINT = '/api/v1/response-handlers';
    private const SCOPE = 'response-handlers:manage';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->setUpDatabase(static::$kernel);

        $this->addFixture(self::getContainer()->get(ResponseHandlerFixture::class));
        $this->executeFixtures();
    }

    public function testItThrowsExceptionOnUnauthorizedRequest(): void
    {
        $response = $this->makeRequest('tenant-1', ['wrong:scope']);

        $this->assertStringStartsWith('Bearer', $response->headers->get('www-authenticate'));
        $this->assertEquals(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testItThrowsExceptionOnRequestHavingWrongScope(): void
    {
        $response = $this->makeRequest();

        $this->assertStringStartsWith('Bearer', $response->headers->get('www-authenticate'));
        $this->assertEquals(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testItReturnsExpectedListOfResponseHandlers(): void
    {
        $response = $this->makeRequest('tenant-1', [self::SCOPE]);

        $responseData = json_decode($response->getContent(), true);
        self::assertIsArray($responseData['data']);
        self::assertCount(2, $responseData['data']);

        $rhMatchAllData = $responseData['data'][0];
        $rhMatchAll = $this->getResponseHandlerByReference(ResponseHandlerFixture::RESPONSE_HANDLER_MATCH_ALL_1_REF);

        self::assertSame($rhMatchAll->getId(), $rhMatchAllData['id']);
        self::assertSame($rhMatchAll->getProcessingRules(), $rhMatchAllData['processingRules']);
        self::assertSame(ResponseHandler::MATCH_ALL_PATTERN, $rhMatchAllData['deliveryId']);

        $rhMatchDeliveryData = $responseData['data'][1];
        $rhMatchDelivery = $this->getResponseHandlerByReference(
            ResponseHandlerFixture::RESPONSE_HANDLER_MATCH_DELIVERY_1_REF
        );

        self::assertSame($rhMatchDelivery->getId(), $rhMatchDeliveryData['id']);
        self::assertSame($rhMatchDelivery->getProcessingRules(), $rhMatchDeliveryData['processingRules']);
        self::assertSame($rhMatchDelivery->getDelivery()->getTaoIdentifier(), $rhMatchDeliveryData['deliveryId']);
    }

    private function makeRequest(string $tenantId = null, array $scopes = []): Response
    {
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

        $this->client->request(Request::METHOD_GET, self::API_ENDPOINT, [], [], $headers);

        return $this->client->getResponse();
    }
}
