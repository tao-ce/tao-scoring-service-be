<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentTest\Package\Processor;

use App\Domain\Entity\Delivery;
use App\Domain\Exception\DeliveryNotFoundException;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Collection\AssessmentTestCollection;
use App\Qti\AssessmentTest\Loader\AssessmentTestLoaderInterface;
use App\Qti\AssessmentTest\Package\Processor\Exception\DeliveryPackageProcessingException;
use App\Qti\AssessmentTest\Package\Processor\DeliveryPackageProcessor;
use App\Repository\DeliveryRepository;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

class SolarDeliveryPackageProcessorTest extends TestCase
{
    private const SOLAR_DELIVERY_ID = 'solar-delivery-id';
    private DeliveryRepository|MockObject $deliveryRepositoryMock;
    private AssessmentTestLoaderInterface|MockObject $assessmentTestLoaderMock;
    private LoggerInterface|MockObject $loggerMock;
    private DeliveryPackageProcessor $subject;

    protected function setUp(): void
    {
        $this->deliveryRepositoryMock = $this->createMock(DeliveryRepository::class);
        $this->assessmentTestLoaderMock = $this->createMock(AssessmentTestLoaderInterface::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new DeliveryPackageProcessor(
            $this->deliveryRepositoryMock,
            $this->assessmentTestLoaderMock,
            $this->loggerMock
        );
    }

    public function testItProcessesDeliveryPackage(): void
    {
        $assessmentTestMock = $this->createMock(AssessmentTestInterface::class);
        $assessmentTestCollectionMock = $this->createMock(AssessmentTestCollection::class);
        $assessmentTestCollectionMock->addDefaultTest($assessmentTestMock);

        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('findByTaoIdentifier')
            ->with(self::SOLAR_DELIVERY_ID, 'tenant-1')
            ->willThrowException(
                DeliveryNotFoundException::fromFindByTaoIdentifier(self::SOLAR_DELIVERY_ID, 'tenant-1')
            );

        $this->assessmentTestLoaderMock
            ->expects(self::once())
            ->method('loadByDeliveryIdWitLocalizedTests')
            ->with(self::SOLAR_DELIVERY_ID)
            ->willReturn($assessmentTestCollectionMock);

        $assessmentTestCollection = $this->subject->process(self::SOLAR_DELIVERY_ID, 'tenant-1');

        self::assertSame($assessmentTestCollectionMock, $assessmentTestCollection);
        self::assertEquals($assessmentTestCollectionMock->getDefaultTest(), $assessmentTestCollection->getDefaultTest());
        self::assertSame($assessmentTestCollectionMock->getTests(), $assessmentTestCollection->getTests());
    }

    public function testItTerminatesIfDeliveryExistsAlready(): void
    {
        $this->expectException(DeliveryPackageProcessingException::class);

        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('findByTaoIdentifier')
            ->with(self::SOLAR_DELIVERY_ID, 'tenant-1')
            ->willReturn($this->createMock(Delivery::class));

        $this->assessmentTestLoaderMock
            ->expects(self::never())
            ->method('loadByDeliveryIdWitLocalizedTests');

        $this->subject->process(self::SOLAR_DELIVERY_ID, 'tenant-1');
    }

    public function testItTerminatesOnTestLoadingException(): void
    {
        $this->expectException(DeliveryPackageProcessingException::class);

        $this->deliveryRepositoryMock
            ->expects(self::once())
            ->method('findByTaoIdentifier')
            ->with(self::SOLAR_DELIVERY_ID, 'tenant-1')
            ->willThrowException(
                DeliveryNotFoundException::fromFindByTaoIdentifier(self::SOLAR_DELIVERY_ID, 'tenant-1')
            );

        $this->assessmentTestLoaderMock
            ->expects(self::once())
            ->method('loadByDeliveryIdWitLocalizedTests')
            ->with(self::SOLAR_DELIVERY_ID)
            ->willThrowException(new RuntimeException('Test loading error'));

            $this->subject->process(self::SOLAR_DELIVERY_ID, 'tenant-1');
    }
}
