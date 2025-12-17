<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Model;

use App\Domain\Entity\DeliveryExecution;
use App\Scoring\Model\ScorableDeliveryExecutionCollection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ScorableDeliveryExecutionCollectionTest extends TestCase
{
    /** @var ScorableDeliveryExecutionCollection */
    private $subject;

    /** @var DeliveryExecution|MockObject */
    private $deliveryExecutionMock;

    protected function setUp(): void
    {
        $this->deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $this->subject = new ScorableDeliveryExecutionCollection($this->deliveryExecutionMock);
    }

    public function testGetDeliveryExecution(): void
    {
        $this->assertSame($this->deliveryExecutionMock, $this->subject->getDeliveryExecution());
    }

    public function testItemRefFunctions(): void
    {
        $this->assertEmpty($this->subject->getQtiIdentifiers());
        $this->subject->addQtiIdentifier('foo', ['a' => 'b']);
        $this->assertSame(['foo' =>  ['a' => 'b']], $this->subject->getQtiIdentifiers());
        $this->subject->addQtiIdentifier('bar', ['c' => 'd']);
        $this->assertSame(['foo' => ['a' => 'b'], 'bar' => ['c' => 'd']], $this->subject->getQtiIdentifiers());
    }
}
