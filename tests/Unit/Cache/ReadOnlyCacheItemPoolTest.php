<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Cache;

use App\Cache\ReadOnlyCacheItemPool;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;

final class ReadOnlyCacheItemPoolTest extends TestCase
{
    /** @var MockObject|CacheItemPoolInterface */
    private $parentPoolMock;
    private ReadOnlyCacheItemPool $subject;

    protected function setUp(): void
    {
        $this->parentPoolMock = $this->createMock(CacheItemPoolInterface::class);

        $this->subject = new ReadOnlyCacheItemPool($this->parentPoolMock, $this->createMock(LoggerInterface::class));
    }

    public function testGetItem()
    {
        $itemMock = $this->createMock(CacheItemInterface::class);

        $this->parentPoolMock
            ->expects($this->once())
            ->method('getItem')
            ->with('k1')
            ->willReturn($itemMock);

        $this->assertSame($itemMock, $this->subject->getItem('k1'));
    }

    public function testGetItems()
    {
        $items = [$this->createMock(CacheItemInterface::class)];

        $this->parentPoolMock
            ->expects($this->once())
            ->method('getItems')
            ->with(['k1'])
            ->willReturn($items);

        $this->assertSame($items, $this->subject->getItems(['k1']));
    }

    public function testHasItem()
    {
        $this->parentPoolMock
            ->expects($this->once())
            ->method('hasItem')
            ->with('k1')
            ->willReturn(true);

        $this->assertTrue($this->subject->hasItem('k1'));
    }

    public function testClear()
    {
        $this->parentPoolMock
            ->expects($this->never())
            ->method('clear');

        $this->assertTrue($this->subject->clear());
    }

    public function testDeleteItem()
    {
        $this->parentPoolMock
            ->expects($this->never())
            ->method('deleteItem');

        $this->assertTrue($this->subject->deleteItem('k1'));
    }

    public function testDeleteItems()
    {
        $this->parentPoolMock
            ->expects($this->never())
            ->method('deleteItems');

        $this->assertTrue($this->subject->deleteItems(['k1']));
    }

    public function testSave()
    {
        $this->parentPoolMock
            ->expects($this->never())
            ->method('save');

        $this->assertTrue($this->subject->save($this->createMock(CacheItemInterface::class)));
    }

    public function testSaveDeferred()
    {
        $this->parentPoolMock
            ->expects($this->never())
            ->method('saveDeferred');

        $this->assertTrue($this->subject->saveDeferred($this->createMock(CacheItemInterface::class)));
    }

    public function testCommit()
    {
        $this->parentPoolMock
            ->expects($this->never())
            ->method('commit');

        $this->assertTrue($this->subject->commit());
    }
}
