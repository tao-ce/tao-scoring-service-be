<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Result;

use App\Domain\Entity\DeliveryExecution;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Service\Result\ResultSubmitterRegistry;
use App\Service\Result\Submitter\ResultSubmitterInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

class ResultSubmitterRegistryTest extends TestCase
{
    /** @var MockObject|LoggerInterface */
    private $loggerMock;

    /** @var AssessmentResultUpdate|MockObject */
    private $resultUpdateMock;

    /** @var DeliveryExecution|MockObject */
    private $deliveryExecutionMock;

    protected function setUp(): void
    {
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->resultUpdateMock = $this->createMock(AssessmentResultUpdate::class);
        $this->deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
    }

    public function testItCanSubmitResultIfMatchingSubmitterExist(): void
    {
        $submitters = [
            $this->createSubmitterMock(),
            $this->createSubmitterMock(),
            $this->createSubmitterMock(true)
        ];

        $subject = new ResultSubmitterRegistry($submitters, $this->loggerMock);

        $this->loggerMock
            ->expects(self::once())
            ->method('info');

        $subject->submitResult($this->resultUpdateMock, $this->deliveryExecutionMock);
    }

    public function testItThrowsExceptionIfNotMatchingSubmitterExist(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to find suitable result submitter');

        $submitters = [
            $this->createSubmitterMock(),
            $this->createSubmitterMock(),
            $this->createSubmitterMock()
        ];

        $subject = new ResultSubmitterRegistry($submitters, $this->loggerMock);

        $this->loggerMock
            ->expects(self::never())
            ->method('info');

        $subject->submitResult($this->resultUpdateMock, $this->deliveryExecutionMock);
    }

    private function createSubmitterMock(bool $isMatching = false): ResultSubmitterInterface
    {
        $submitterMock = $this->createMock(ResultSubmitterInterface::class);
        $submitterMock->method('canSubmit')->willReturn($isMatching);

        return $submitterMock;
    }
}
