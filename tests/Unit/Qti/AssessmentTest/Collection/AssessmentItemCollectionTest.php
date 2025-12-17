<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentTest\Collection;

use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;
use PHPUnit\Framework\TestCase;

final class AssessmentItemCollectionTest extends TestCase
{
    /** @var AssessmentItemCollection */
    private $assessmentItemCollection;

    protected function setUp(): void
    {
        $this->assessmentItemCollection = new AssessmentItemCollection();
    }

    public function testAddItems(): void
    {
        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemMock->method('getIdentifier')->willReturn('IDENTIFIER');

        $this->assessmentItemCollection->addItem($assessmentItemMock);
        $this->assessmentItemCollection->addItem($assessmentItemMock);

        self::assertSame(['IDENTIFIER' => $assessmentItemMock], $this->assessmentItemCollection->getItems());
    }

    public function testCount(): void
    {
        $assessmentItemFirstMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemFirstMock->method('getIdentifier')->willReturn('FIRST');

        $assessmentItemSecondMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemSecondMock->method('getIdentifier')->willReturn('SECOND');

        $this->assessmentItemCollection->addItem($assessmentItemFirstMock);
        $this->assessmentItemCollection->addItem($assessmentItemSecondMock);
        $this->assessmentItemCollection->addItem($assessmentItemFirstMock);

        self::assertSame(2, $this->assessmentItemCollection->count());
    }
}
