<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Collection;

use App\Domain\Collection\ProcessingRules;
use App\Domain\Collection\ScorableItems;
use App\Domain\Entity\ScorableItem;
use App\Domain\ValueObject\ResponseHandler\EngineProcessingRule;
use DomainException;
use PHPUnit\Framework\TestCase;

final class ScorableItemsTest extends TestCase
{
    public function testGetMap(): void
    {
        $scorableItems = new ScorableItems(
            [
                new ScorableItem('qti-1'),
                (new ScorableItem('qti-2'))->setResponse(['foo' => 'bar']),
                new ScorableItem('qti-3'),
            ]
        );

        self::assertSame(
            [
                'qti-1' => null,
                'qti-2' => ['foo' => 'bar'],
                'qti-3' => null,
            ],
            $scorableItems->getMap()
        );
    }

    public function testSetGetElement(): void
    {
        $scorableItems = new ScorableItems([]       );
        $scorableItem =  new ScorableItem('bar');

        $scorableItems['foo'] = $scorableItem;
        self::assertSame($scorableItems['foo'], $scorableItem);

        $this->expectException(DomainException::class);
        $scorableItems['foo'] = new \stdClass();
    }


    public function testAdd(): void
    {
        $scorableItems = new ScorableItems([]);
        $scorableItem =  new ScorableItem('bar');

        self::assertTrue($scorableItems->isEmpty());

        $scorableItems->add($scorableItem);

        self::assertFalse($scorableItems->isEmpty());
    }

    public function testUnsupportedMember(): void
    {
        $this->expectException(DomainException::class);

        new ScorableItems(
            [
                new \stdClass()
            ]
        );
    }
}
