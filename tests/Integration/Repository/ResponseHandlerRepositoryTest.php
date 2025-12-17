<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Entity\Delivery;
use App\Domain\Exception\ResponseHandlerNotFoundException;
use App\Repository\ResponseHandlerRepository;
use App\Tests\Fixtures\DeliveryFixture;
use App\Tests\Fixtures\ResponseHandlerFixture;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\FixtureReferenceResolverTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class ResponseHandlerRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;
    use FixtureReferenceResolverTrait;

    private const TENANT_1 = 'tenant-1';
    private const TENANT_2 = 'tenant-2';

    /** @var ResponseHandlerRepository */
    private $subject;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());
        $this->addFixture(self::getContainer()->get(ResponseHandlerFixture::class));
        $this->executeFixtures();

        $this->subject = self::getContainer()->get(ResponseHandlerRepository::class);
    }

    public function testItCanFindByIdAndTenant(): void
    {
        $responseHandler = $this->getResponseHandlerByReference(
            ResponseHandlerFixture::RESPONSE_HANDLER_MATCH_ALL_1_REF
        );

        $result = $this->subject->findByIdAndTenant($responseHandler->getId(), $responseHandler->getTenantId());
        self::assertSame($result->getId(), $responseHandler->getId());
    }

    public function testItThrowsExceptionIfCannotFindByIdAndTenant(): void
    {
        $nonExistingResponseHandlerId = 777;

        $this->expectException(ResponseHandlerNotFoundException::class);
        $this->expectExceptionMessage(
            sprintf('[T:tenant-1] Response Handler with ID `%d` does not exist', $nonExistingResponseHandlerId)
        );

        $this->subject->findByIdAndTenant($nonExistingResponseHandlerId, self::TENANT_1);
    }

    /**
     * @dataProvider deliveryAndTenantDataProvider
     */
    public function testItCanFindByDeliveryAndTenant(?string $deliveryRef, string $tenantRef): void
    {
        /** @var null|Delivery $delivery */
        $delivery = null;
        if ($deliveryRef) {
            $delivery = $this->getDeliveryByReference($deliveryRef);
        }

        $responseHandler = $this->subject->findByDeliveryAndTenant($delivery, $tenantRef);

        self::assertSame($delivery, $responseHandler->getDelivery());
        self::assertSame($tenantRef, $responseHandler->getTenantId());
    }

    public function deliveryAndTenantDataProvider(): array
    {
        return [
            'tenant-1-no-delivery' => [null, 'tenant-1'],
            'tenant-1-delivery-based' => [DeliveryFixture::DELIVERY_1_REF, 'tenant-1'],
            'tenant-2-no-delivery' => [null, 'tenant-2'],
            'tenant-2-delivery-based' => [DeliveryFixture::DELIVERY_3_REF, 'tenant-2'],
        ];
    }

    public function testItThrowsExceptionIfCannotFindByDeliveryAndTenant(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveryFixture::DELIVERY_4_REF);

        $this->expectException(ResponseHandlerNotFoundException::class);
        $this->expectExceptionMessage(
            sprintf('Response Handler for Delivery with ID `%s` does not exist', $delivery->getTaoIdentifier())
        );

        $this->subject->findByDeliveryAndTenant($delivery, self::TENANT_1);
    }

    public function testItCantFindAllByTenant(): void
    {
        $responseHandlersTenant1 = $this->subject->findAllByTenant(self::TENANT_1);
        self::assertCount(2, $responseHandlersTenant1);

        foreach ($responseHandlersTenant1 as $responseHandler) {
            self::assertSame(self::TENANT_1, $responseHandler->getTenantId());
        }

        $responseHandlersTenant2 = $this->subject->findAllByTenant(self::TENANT_2);
        self::assertCount(2, $responseHandlersTenant2);

        foreach ($responseHandlersTenant2 as $responseHandler) {
            self::assertSame(self::TENANT_2, $responseHandler->getTenantId());
        }
    }
}
