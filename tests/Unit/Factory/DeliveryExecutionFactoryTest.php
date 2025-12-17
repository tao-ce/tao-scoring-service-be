<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Domain\Entity\Delivery;
use App\Factory\DeliveryExecutionFactory;
use PHPUnit\Framework\TestCase;

class DeliveryExecutionFactoryTest extends TestCase
{

    private DeliveryExecutionFactory $subject;

    protected function setUp(): void
    {
        $this->subject = new DeliveryExecutionFactory();
    }

    public function testItCanCreateDeliveryExecution(): void
    {
        $delivery = $this->createMock(Delivery:: class);

        $params = [
            $taoIdentifier          = 'deliveryExecutionId',
            $testTakerId            = 'testTakerId',
            $assessmentResultPath   = 'assessmentResultPath',
            $delivery,
            $testTakerGroupId       = 'group1',
            $ltiClientId            = 'ltiClientId',
            $originalIssuer         = 'originalIssuer',
            $ags                    = [],
            $attempt                = 1,
            $current                = true,
            $locale                 = 'en-EN'
        ];

        $deliveryExecution = $this->subject->createDeliveryExecution(...$params);

        $this->assertSame($delivery, $deliveryExecution->getDelivery());
        $this->assertSame($taoIdentifier, $deliveryExecution->getTaoIdentifier());
        $this->assertSame($assessmentResultPath, $deliveryExecution->getAssessmentResultPath());
        $this->assertSame($testTakerId, $deliveryExecution->getTaoTestTakerIdentifier());
        $this->assertSame($testTakerGroupId, $deliveryExecution->getTaoTestTakerGroupIdentifier());
        $this->assertSame($ltiClientId, $deliveryExecution->getLtiClientId());
        $this->assertSame($originalIssuer, $deliveryExecution->getLtiPlatformIssuer());
        $this->assertSame($ags, $deliveryExecution->getLtiAgsClaim());
        $this->assertSame($attempt, $deliveryExecution->getAttempt());
        $this->assertSame($current, $deliveryExecution->isCurrent());
        $this->assertSame($locale, $deliveryExecution->getLocale());
    }
}
