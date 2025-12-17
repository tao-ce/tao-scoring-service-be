<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Factory;

use App\Domain\Entity\Delivery;
use App\Scoring\Factory\ScorableDeliveryCollectionFactory;
use App\Scoring\Model\ScorableDeliveryCollection;
use PHPUnit\Framework\TestCase;

class ScorableDeliveryCollectionFactoryTest extends TestCase
{
    /** @var ScorableDeliveryCollectionFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new ScorableDeliveryCollectionFactory();
    }

    public function testCreate(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);

        $collection = $this->subject->create($deliveryMock);

        $this->assertInstanceOf(ScorableDeliveryCollection::class, $collection);
        $this->assertSame($deliveryMock, $collection->getDelivery());
        $this->assertSame([], $collection->getItems());
    }
}
