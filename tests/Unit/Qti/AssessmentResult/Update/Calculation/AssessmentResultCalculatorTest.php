<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Calculation;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Qti\AssessmentResult\AssessmentResultInterface;
use App\Qti\AssessmentResult\Loader\AssessmentResultLoaderInterface;
use App\Qti\AssessmentResult\Update\Calculation\AssessmentResultCalculator;
use App\Qti\AssessmentResult\Update\Factory\ResultUpdateFactory;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Update\Updater\AssessmentResultItemLevelUpdater;
use App\Qti\AssessmentResult\Update\Updater\AssessmentResultTestLevelUpdater;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Loader\AssessmentTestLoaderInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use qtism\data\results\AssessmentResult as QtiAssessmentResult;

class AssessmentResultCalculatorTest extends TestCase
{
    private const TAO_DELIVERY_ID = 'tao-delivery-id';
    private const ASSESSMENT_RESULT_PATH = 'assessment-result-path';

    /** @var MockObject|AssessmentTestLoaderInterface */
    private MockObject $testLoaderMock;

    /** @var MockObject|AssessmentResultLoaderInterface */
    private MockObject $resultLoaderMock;

    /** @var MockObject|ResultUpdateFactory */
    private MockObject $resultUpdateFactoryMock;

    /** @var MockObject|AssessmentResultItemLevelUpdater */
    private MockObject $itemLevelUpdaterMock;

    /** @var MockObject|AssessmentResultTestLevelUpdater */
    private MockObject $testLevelUpdaterMock;

    /** @var AssessmentResultCalculator */
    private AssessmentResultCalculator $subject;

    protected function setUp(): void
    {
        $this->testLoaderMock = $this->createMock(AssessmentTestLoaderInterface::class);
        $this->resultLoaderMock = $this->createMock(AssessmentResultLoaderInterface::class);
        $this->resultUpdateFactoryMock = $this->createMock(ResultUpdateFactory::class);
        $this->itemLevelUpdaterMock = $this->createMock(AssessmentResultItemLevelUpdater::class);
        $this->testLevelUpdaterMock = $this->createMock(AssessmentResultTestLevelUpdater::class);

        $this->subject = new AssessmentResultCalculator(
            $this->testLoaderMock,
            $this->resultLoaderMock,
            $this->resultUpdateFactoryMock,
            $this->itemLevelUpdaterMock,
            $this->testLevelUpdaterMock
        );
    }

    public function testItRecalculatesResults(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn(self::TAO_DELIVERY_ID);
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);
        $deliveryExecutionMock->method('getAssessmentResultPath')->willReturn(self::ASSESSMENT_RESULT_PATH);
        $deliveryExecutionMock->method('getScorableTest')->willReturn(null);
        $deliveryExecutionMock->method('isItemLevelScorable')->willReturn(true);

        $testMock = $this->createMock(AssessmentTestInterface::class);
        $this->testLoaderMock
            ->expects(self::once())
            ->method('loadByDeliveryId')
            ->with(self::TAO_DELIVERY_ID)
            ->willReturn($testMock);

        $qtiAssessmentResult = $this->createMock(QtiAssessmentResult::class);

        $resultMock = $this->createMock(AssessmentResultInterface::class);
        $resultMock->method('getResult')->willReturn($qtiAssessmentResult);

        $this->resultLoaderMock
            ->expects(self::once())
            ->method('loadFromAssessmentResultPath')
            ->with(self::ASSESSMENT_RESULT_PATH)
            ->willReturn($resultMock);

        $resultUpdateMock = $this->createMock(AssessmentResultUpdate::class);
        $this->resultUpdateFactoryMock
            ->expects(self::once())
            ->method('createFromAssessmentResult')
            ->with($qtiAssessmentResult)
            ->willReturn($resultUpdateMock);

        $this->itemLevelUpdaterMock
            ->expects(self::once())
            ->method('update')
            ->with($deliveryExecutionMock, $testMock, $resultMock, $resultUpdateMock);

        $this->testLevelUpdaterMock
            ->expects(self::once())
            ->method('update')
            ->with($deliveryExecutionMock, $testMock, $qtiAssessmentResult, $resultUpdateMock);

        $result = $this->subject->recalculateResults($deliveryExecutionMock, false);
        self::assertSame($resultUpdateMock, $result);
    }
}
