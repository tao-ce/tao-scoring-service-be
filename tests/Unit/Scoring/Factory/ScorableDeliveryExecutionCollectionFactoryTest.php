<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Factory;

use App\Domain\Entity\DeliveryExecution;
use App\Scoring\Factory\ScorableDeliveryExecutionCollectionFactory;
use App\Scoring\Model\ScorableDeliveryExecutionCollection;
use PHPUnit\Framework\TestCase;

class ScorableDeliveryExecutionCollectionFactoryTest extends TestCase
{
    /** @var ScorableDeliveryExecutionCollectionFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new ScorableDeliveryExecutionCollectionFactory();
    }

    public function testCreate(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);

        $collection = $this->subject->create($deliveryExecutionMock);

        $this->assertInstanceOf(ScorableDeliveryExecutionCollection::class, $collection);
        $this->assertSame($deliveryExecutionMock, $collection->getDeliveryExecution());
        $this->assertSame([], $collection->getQtiIdentifiers());
    }
}
