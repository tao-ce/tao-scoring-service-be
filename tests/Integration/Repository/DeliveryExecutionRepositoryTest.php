<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\DeliveryExecutionNotFoundException;
use App\Repository\DeliveryExecutionRepository;
use App\Tests\Fixtures\DeliveryExecutionFixture;
use App\Tests\Fixtures\ScorableItemFixture;
use App\Tests\Fixtures\SubmittedDeliveryExecutionFixture;
use App\Tests\Traits\DatabaseTestingTrait;
use Carbon\Carbon;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DeliveryExecutionRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private const TENANT_1 = 'tenant-1';
    private const TENANT_2 = 'tenant-2';
    
    private DeliveryExecutionRepository $subject;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->addFixture(self::getContainer()->get(DeliveryExecutionFixture::class));
        $this->addFixture(self::getContainer()->get(SubmittedDeliveryExecutionFixture::class));
        $this->addFixture(self::getContainer()->get(ScorableItemFixture::class));
        $this->executeFixtures();

        $this->subject = self::getContainer()->get(DeliveryExecutionRepository::class);
    }

    public function testFindByIdFindsDeliveryExecutionSuccessfully(): void
    {
        /** @var DeliveryExecution $expectedDeliveryExecution */
        $expectedDeliveryExecution = $this->getFixtureByReference('deliveryExecution_1', DeliveryExecution::class);

        $foundDeliveryExecution = $this->subject->findById(1, self::TENANT_1);
        self::assertSame($expectedDeliveryExecution, $foundDeliveryExecution);
    }

    public function testFindByIdThrowsExceptionIfDeliveryExecutionByIdDoesNotExist(): void
    {
        $this->expectException(DeliveryExecutionNotFoundException::class);

        $this->subject->findById(99999, self::TENANT_1);
    }

    public function testFindByIdThrowsExceptionAtIncorrectTenant(): void
    {
        $this->expectException(DeliveryExecutionNotFoundException::class);

        $this->subject->findById(1, self::TENANT_2);
    }

    public function testFindByTaoIdentifierFindsDeliveryExecutionSuccessfully(): void
    {
        /** @var DeliveryExecution $expectedDeliveryExecution */
        $expectedDeliveryExecution = $this->getFixtureByReference('deliveryExecution_1', DeliveryExecution::class);

        $foundDeliveryExecution = $this->subject->findByTaoIdentifier('deliveryExecution_1',1, self::TENANT_1);
        self::assertSame($expectedDeliveryExecution, $foundDeliveryExecution);
    }

    public function testFindByTaoIdentifierThrowsExceptionAtIncorrectTaoIdentifierAndCorrectTenant(): void
    {
        $this->expectException(DeliveryExecutionNotFoundException::class);

        $this->subject->findByTaoIdentifier('incorrectTaoIdentifier', 1, self::TENANT_1);
    }

    public function testFindByTaoIdentifierThrowsExceptionAtCorrectTaoIdentifierAndIncorrectTenant(): void
    {
        $this->expectException(DeliveryExecutionNotFoundException::class);

        $this->subject->findByTaoIdentifier('deliveryExecution_1', 1, self::TENANT_2);
    }

    public function testFindByStatus(): void
    {
        self::assertSame(
            count($this->subject->findAll()) - 2, // 2 submitted Delivery Execution.
            count($this->subject->findByStatus(DeliveryExecution::STATUS_PENDING))
        );
    }

    public function testFindAllByStatusDeliveryTaoIdentifier(): void
    {
        /** @var DeliveryExecution $firstDeliveryExecution */
        $deliveryExecution = $this->getFixtureByReference('deliveryExecution_1', DeliveryExecution::class);

        self::assertCount(
            10,
            $this->subject->findAllByStatusDeliveryTaoIdentifier(
                DeliveryExecution::STATUS_PENDING,
                [$deliveryExecution->getDelivery()->getTaoIdentifier()]
            )
        );
    }

    public function testFindAllByStatusTaoIdentifier(): void
    {
        /** @var DeliveryExecution $firstDeliveryExecution */
        $firstDeliveryExecution = $this->getFixtureByReference('deliveryExecution_1', DeliveryExecution::class);

        /** @var DeliveryExecution $secondDeliveryExecution */
        $secondDeliveryExecution = $this->getFixtureByReference('deliveryExecution_2', DeliveryExecution::class);

        self::assertCount(
            2,
            $this->subject->findAllByStatusTaoIdentifier(
                DeliveryExecution::STATUS_PENDING,
                [
                    $firstDeliveryExecution->getTaoIdentifier(),
                    $secondDeliveryExecution->getTaoIdentifier(),
                ]
            )
        );
    }

    public function testFindAllByScorableItemSchedule(): void
    {
        self::assertCount(
            2,
            $this->subject->findAllByScorableItemSchedule(
                Carbon::now(),
                100
            )
        );
    }
}
