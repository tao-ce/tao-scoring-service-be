<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler\Event;

use App\Domain\Entity\Delivery;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\AssessmentTestProcessor;
use App\Qti\AssessmentTest\Collection\AssessmentTestCollection;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Tests\Unit\MessageHandler\AbstractMessageHandlerTest;
use OAT\Library\GraderMessengerBridge\Message\Event\DeliveryPublishedEvent;
use App\MessageHandler\Event\DeliveryPublishedEventHandler;
use App\Qti\AssessmentTest\Package\Processor\Exception\DeliveryPackageProcessingException;
use App\Qti\AssessmentTest\Package\Processor\DeliveryPackageProcessor;
use App\Service\Delivery\DeliveryCreator;
use PHPUnit\Framework\MockObject\MockObject;
use qtism\data\AssessmentTest;
use RuntimeException;

class DeliveryPublishedEventHandlerTest extends AbstractMessageHandlerTest
{
    private const SOLAR_DELIVERY_ID = 'taoDeliveryId';
    private const TEST_TITLE = 'testTitle';
    private const LOCALE = 'en-EN';
    private const TEST_QTI_IDENTIFIER = 'testQtiIdentifier';

    private Delivery|MockObject $deliveryMock;
    private DeliveryPackageProcessor|MockObject $deliveryPackageProcessorMock;
    private DeliveryCreator|MockObject $deliveryCreatorMock;
    private AssessmentTestProcessor|MockObject $assessmentTestProcessorMock;
    private ScoringEngineRegistry|MockObject $scoringEngineRegistryMock;

    private DeliveryPublishedEventHandler $subject;
    protected function setUp(): void
    {
        parent::setUp();

        $this->deliveryMock = $this->createMock(Delivery::class);
        $this->deliveryMock->method('getTenantId')->willReturn(self::TENANT_ID);
        $this->deliveryMock->method('getTaoIdentifier')->willReturn(self::SOLAR_DELIVERY_ID);
        $this->deliveryMock->method('getDefaultLocale')->willReturn(null);

        $this->deliveryPackageProcessorMock = $this->createMock(DeliveryPackageProcessor::class);
        $this->deliveryCreatorMock = $this->createMock(DeliveryCreator::class);
        $this->assessmentTestProcessorMock = $this->createMock(AssessmentTestProcessor::class);
        $this->scoringEngineRegistryMock = $this->createMock(ScoringEngineRegistry::class);

        $this->subject = new DeliveryPublishedEventHandler(
            $this->deliveryCreatorMock,
            $this->assessmentTestProcessorMock,
            $this->scoringEngineRegistryMock,
            $this->deliveryPackageProcessorMock,
            $this->connectionMock,
            $this->loggerMock
        );
    }

    public function testHandle(): void
    {
        $itemIds = ['item-1', 'item-2'];

        $defaultTestMock = $this->createTestMock($itemIds);
        $testCollectionMock = $this->createMock(AssessmentTestCollection::class);

        $this->deliveryPackageProcessorMock
            ->expects(self::once())
            ->method('process')
            ->with(
                self::SOLAR_DELIVERY_ID,
                self::TENANT_ID
            )
            ->willReturn($testCollectionMock);

        $testCollectionMock
            ->expects(self::once())
            ->method('getDefaultTest')
            ->willReturn($defaultTestMock);

        $this->deliveryCreatorMock
            ->expects(self::once())
            ->method('createDelivery')
            ->with(
                self::SOLAR_DELIVERY_ID,
                self::TEST_TITLE,
                self::TEST_QTI_IDENTIFIER,
                self::TENANT_ID
            )
            ->willReturn($this->deliveryMock);

        $this->scoringEngineRegistryMock
            ->expects($this->once())
            ->method('getEligibleEnginesForTests')
            ->willReturn(['manual']);

        $this->assessmentTestProcessorMock
            ->expects(self::once())
            ->method('process')
            ->with(
                $testCollectionMock,
                $this->deliveryMock
            );


        $this->connectionMock
            ->expects(self::never())
            ->method('rollBack');

        $this->handleMessage();
    }

    public function testHandleWithLocalizedDelivery(): void
    {
        $itemIds = ['item-1', 'item-2'];
        $itemIdsLocal = ['item-1-local', 'item-2-local'];

        $defaultTestMock = $this->createTestMock($itemIds);
        $localizedTestMock = $this->createTestMock($itemIdsLocal);
        $testCollectionMock = $this->createMock(AssessmentTestCollection::class);

        $testCollectionMock->addDefaultTest($defaultTestMock);
        $testCollectionMock->addTest($localizedTestMock, self::LOCALE);

        $this->deliveryPackageProcessorMock
            ->expects(self::once())
            ->method('process')
            ->with(
                self::SOLAR_DELIVERY_ID,
                self::TENANT_ID
            )
            ->willReturn($testCollectionMock);

        $testCollectionMock
            ->expects(self::once())
            ->method('getDefaultTest')
            ->willReturn($defaultTestMock);

        $testCollectionMock
            ->method('getTests')
            ->willReturn(['default' => $defaultTestMock, self::LOCALE => $localizedTestMock]);

        $this->deliveryCreatorMock
            ->expects(self::once())
            ->method('createDelivery')
            ->with(
                self::SOLAR_DELIVERY_ID,
                self::TEST_TITLE,
                self::TEST_QTI_IDENTIFIER,
                self::TENANT_ID
            )
            ->willReturn($this->deliveryMock);

        $this->scoringEngineRegistryMock
            ->expects($this->once())
            ->method('getEligibleEnginesForTests')
            ->willReturn(['manual']);

        $this->assessmentTestProcessorMock
            ->expects(self::once())
            ->method('process')
            ->with(
                $testCollectionMock,
                $this->deliveryMock
            );

        $this->connectionMock
            ->expects(self::never())
            ->method('rollBack');

        $this->handleMessage();
    }

    public function testHandlingSilentlyTerminatedOnProcessingDeliveryPackageException(): void
    {

        $this->deliveryPackageProcessorMock
            ->expects(self::once())
            ->method('process')
            ->with(
                self::SOLAR_DELIVERY_ID,
                'tenant-id'
            )
            ->willThrowException(new DeliveryPackageProcessingException('message'));

        $this->deliveryCreatorMock
            ->expects(self::never())
            ->method('createDelivery');

        $this->assessmentTestProcessorMock
            ->expects(self::never())
            ->method('process');

        $this->connectionMock
            ->expects(self::never())
            ->method('rollBack');

        $this->handleMessage();
    }

    public function testHandlingTerminatedOnLoadingQtiTestError(): void
    {
        $this->deliveryCreatorMock
            ->expects(self::never())
            ->method('createDelivery');

        $this->deliveryPackageProcessorMock
            ->expects(self::once())
            ->method('process')
            ->with(
                self::SOLAR_DELIVERY_ID,
                'tenant-id'
            )
            ->willThrowException(new DeliveryPackageProcessingException());

        $this->connectionMock
            ->expects(self::never())
            ->method('rollBack');

        $this->handleMessage();
    }

    public function testHandlingTerminatedOnProcessingDeliveryPackageException(): void
    {
        $expectedMsg = 'Unrecoverable delivery package processing exception';
        $this->expectException(RuntimeException::class);

        $assessmentTestMock = $this->createMock(AssessmentTest::class);
        $assessmentTestMock
            ->method('getTitle')
            ->willReturn(self::TEST_TITLE);
        $assessmentTestMock
            ->method('getIdentifier')
            ->willReturn(self::TEST_QTI_IDENTIFIER);

        $this->deliveryPackageProcessorMock
            ->expects(self::once())
            ->method('process')
            ->with(
                self::SOLAR_DELIVERY_ID,
                'tenant-id'
            )
            ->willThrowException(new RuntimeException($expectedMsg));

        $this->deliveryCreatorMock
            ->expects(self::never())
            ->method('createDelivery');

        $this->assessmentTestProcessorMock
            ->expects(self::never())
            ->method('process');

        $this->connectionMock
            ->expects(self::once())
            ->method('rollBack');

        $this->handleMessage();
    }

    public function testHandlingTerminatedOnCreateDeliveryError(): void
    {

        $defaultTestMock = $this->createTestMock(['item-1']);
        $testCollectionMock = $this->createMock(AssessmentTestCollection::class);

        $errorMessage = sprintf(
            'Unable to save entity `%s` to database: delivery saving error',
            self::SOLAR_DELIVERY_ID
        );
        $this->expectHandlingWillBeTerminated($errorMessage);

        $this->deliveryPackageProcessorMock
            ->expects(self::once())
            ->method('process')
            ->with(
                self::SOLAR_DELIVERY_ID,
                'tenant-id'
            )
            ->willReturn($testCollectionMock);

        $testCollectionMock
            ->expects(self::once())
            ->method('getDefaultTest')
            ->willReturn($defaultTestMock);

        $this->deliveryCreatorMock
            ->expects(self::once())
            ->method('createDelivery')
            ->with(
                self::SOLAR_DELIVERY_ID,
                self::TEST_TITLE,
                self::TEST_QTI_IDENTIFIER,
                'tenant-id'
            )
            ->willThrowException(new RuntimeException('delivery saving error'));

        $this->assessmentTestProcessorMock
            ->expects(self::never())
            ->method('process');

        $this->connectionMock
            ->expects(self::once())
            ->method('rollBack');

        $this->handleMessage();
    }

    private function createTestMock(array $itemIds): AssessmentTestInterface
    {
        $scorableItems = array_map(
            function (string $itemId): AssessmentItemInterface {
                $mock = $this->createMock(AssessmentItemInterface::class);
                $mock->method('getIdentifier')->willReturn($itemId);

                return $mock;
            },
            $itemIds
        );

        $testMock = $this->createMock(AssessmentTestInterface::class);

        $testMock
            ->method('getItems')
            ->willReturn($scorableItems);

        $testMock
            ->method('getTitle')
            ->willReturn(self::TEST_TITLE);

        $testMock
            ->method('getId')
            ->willReturn(self::TEST_QTI_IDENTIFIER);

        return $testMock;
    }


    /** @noinspection PhpUnhandledExceptionInspection */
    public function handleMessage(array $messageArgs = []): void
    {
        $message = new DeliveryPublishedEvent(
            self::TENANT_ID,
            self::SOLAR_DELIVERY_ID,
            [],
            null,
        );
        $this->subject->__invoke($message);
    }
}
