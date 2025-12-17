<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Model;

use App\Domain\Entity\Delivery;
use App\Scoring\Model\ScorableDeliveryCollection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ScorableDeliveryCollectionTest extends TestCase
{
    /** @var ScorableDeliveryCollection */
    private $subject;

    /** @var Delivery|MockObject */
    private $deliveryMock;

    protected function setUp(): void
    {
        $this->deliveryMock = $this->createMock(Delivery::class);
        $this->subject = new ScorableDeliveryCollection($this->deliveryMock);
    }

    public function testGetDelivery(): void
    {
        $this->assertSame($this->deliveryMock, $this->subject->getDelivery());
    }

    public function testItemRefFunctions(): void
    {
        $this->assertEmpty($this->subject->getItems());
        $this->subject->addItem([123]);
        $this->assertSame([[123]], $this->subject->getItems());
        $this->subject->addItem([321]);
        $this->assertSame([[123], [321]], $this->subject->getItems());
    }
}
