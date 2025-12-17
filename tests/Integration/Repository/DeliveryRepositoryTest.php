<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Entity\Delivery;
use App\Domain\Exception\DeliveryNotFoundException;
use App\Repository\DeliveryRepository;
use App\Tests\Fixtures\DeliveryExecutionFixture;
use App\Tests\Fixtures\DeliveryFixture;
use App\Tests\Traits\DatabaseTestingTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class DeliveryRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private const TENANT_1 = 'tenant-1';
    private const TENANT_2 = 'tenant-2';
    
    private DeliveryRepository $subject;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->addFixture(self::getContainer()->get(DeliveryFixture::class));
        $this->executeFixtures();

        $this->subject = self::getContainer()->get(DeliveryRepository::class);
    }

    public function testFindByTaoIdentifierFindsDeliverySuccessfully(): void
    {
        /** @var Delivery $expectedDelivery */
        $expectedDelivery = $this->getFixtureByReference(DeliveryFixture::DELIVERY_1_REF, Delivery::class);

        $foundDelivery = $this->subject->findByTaoIdentifier(
            DeliveryFixture::TAO_DELIVERY_IDENTIFIER_1,
            self::TENANT_1
        );
        $this->assertSame($expectedDelivery, $foundDelivery);
    }

    public function testFindByTaoIdentifierThrowsExceptionAtInvalidTaoId(): void
    {
        $this->expectException(DeliveryNotFoundException::class);

        $this->subject->findByTaoIdentifier('not-existing-tao-id', self::TENANT_1);
    }

    public function testFindByTaoIdentifierThrowsExceptionAtIncorrectTenant(): void
    {
        $this->expectException(DeliveryNotFoundException::class);

        // Note: TAO_DELIVERY_IDENTIFIER_1 exist under tenant1
        $this->subject->findByTaoIdentifier(DeliveryFixture::TAO_DELIVERY_IDENTIFIER_1, self::TENANT_2);
    }

    public function testFindAllWithoutIndividualResponseHandlerHavingResponses(): void
    {
        $result = $this->subject->findAllWithoutIndividualResponseHandlerHavingResponses(self::TENANT_1);
        self::assertCount(0, $result, 'no deliveries with responses yet');

        // add responses to one delivery
        $this->setUpDatabase(static::bootKernel());
        $this->addFixture(DeliveryExecutionFixture::class);
        $this->executeFixtures();

        $result = $this->subject->findAllWithoutIndividualResponseHandlerHavingResponses(self::TENANT_1);
        self::assertCount(1, $result, 'one delivery has responses now');
    }
}
