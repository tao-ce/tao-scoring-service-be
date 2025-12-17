<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Entity\DeliveryExecution;
use App\Repository\ScorableItemRepository;
use App\Tests\Fixtures\DeliveryExecutionFixture;
use App\Tests\Fixtures\ScorableItemFixture;
use App\Tests\Traits\DatabaseTestingTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ScorableItemRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private ScorableItemRepository $subject;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->addFixture(self::getContainer()->get(ScorableItemFixture::class));
        $this->executeFixtures();

        $this->subject = self::getContainer()->get(ScorableItemRepository::class);
    }

    public function testFindByQtiIdentifier(): void
    {
        /** @var DeliveryExecution $deliveryExecution */
        $deliveryExecution = $this->getFixtureByReference(
            sprintf('%s_%d', DeliveryExecutionFixture::DELIVERY_EXECUTION_REFERENCE_PREFIX, 1),
            DeliveryExecution::class
        );

        self::assertNotNull(
            $this->subject->findByQtiIdentifier(
                'scorable-item-0',
                $deliveryExecution
            )
        );
    }

    public function testCountByStatusSchedule(): void
    {
        /** @var DeliveryExecution $deliveryExecution */
        $deliveryExecution = $this->getFixtureByReference(
            sprintf('%s_%d', DeliveryExecutionFixture::DELIVERY_EXECUTION_REFERENCE_PREFIX, 5),
            DeliveryExecution::class
        );

        self::assertSame(
            1,
            $this->subject->countByStatusSchedule($deliveryExecution)
        );
    }
}
