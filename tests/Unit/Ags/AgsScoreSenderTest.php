<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Ags;

use App\Ags\AgsScoreSender;
use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use InvalidArgumentException;
use OAT\Library\EnvironmentManagementLtiClient\Client\LtiAgsClient;
use OAT\Library\EnvironmentManagementLtiClient\Client\LtiAgsClientInterface;
use OAT\Library\EnvironmentManagementLtiClient\Exception\LtiAgsClientException;
use OAT\Library\Lti1p3Ags\Factory\Score\ScoreFactory;
use OAT\Library\Lti1p3Ags\Model\Score\Score;
use OAT\Library\Lti1p3Ags\Model\Score\ScoreInterface;
use OAT\Library\Lti1p3Ags\Service\Score\Client\ScoreServiceClient;
use OAT\Library\Lti1p3Core\Registration\RegistrationInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

class AgsScoreSenderTest extends TestCase
{
    private AgsScoreSender $subject;
    private LtiAgsClientInterface|MockObject $ltiAgsClientMock;
    private ScoreFactory|MockObject $scoreFactoryMock;
    private RegistrationRepositoryInterface|MockObject $registrationRepositoryMock;
    private LoggerInterface|MockObject $loggerMock;

    protected function setUp(): void
    {
        $this->ltiAgsClientMock = $this->createMock(LtiAgsClientInterface::class);
        $this->scoreFactoryMock = $this->createMock(ScoreFactory::class);
        $this->registrationRepositoryMock = $this->createMock(RegistrationRepositoryInterface::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new AgsScoreSender(
            $this->ltiAgsClientMock,
            $this->scoreFactoryMock,
            $this->registrationRepositoryMock,
            $this->loggerMock
        );
    }

    public function testSendOnValidationFailure(): void
    {
        $deliveryExecution = $this->createMock(DeliveryExecution::class);
        $deliveryExecution->method('checkLtiAgsSupport')->willThrowException(new RuntimeException('reason'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('[] AGS score publication failed: reason');

        $this->subject->send($deliveryExecution);
    }

    public function testSendWithMissingWriteAgsScope(): void
    {
        $deliveryExecution = $this->createMock(DeliveryExecution::class);
        $deliveryExecution->method('getId')->willReturn(1);
        $deliveryExecution->method('getLtiAgsClaim')->willReturn($this->getLtiAgsClaim(false));

        $this->loggerMock
            ->expects($this->once())
            ->method('debug')
            ->with('[1] AGS score publication skipped: Missing scope: https://purl.imsglobal.org/spec/lti-ags/scope/score');

        $this->subject->send($deliveryExecution);
    }

    public function testSendWithRegistrationNotFoundError(): void
    {
        $deliveryExecution = $this->createMock(DeliveryExecution::class);
        $deliveryExecution->method('getId')->willReturn(1);
        $deliveryExecution->method('getLtiClientId')->willReturn('ltiClientId');
        $deliveryExecution->method('getLtiPlatformIssuer')->willReturn('ltiPlatormIssuer');
        $deliveryExecution->method('getLtiAgsClaim')->willReturn($this->getLtiAgsClaim());

        $this->registrationRepositoryMock
            ->expects($this->once())
            ->method('findByPlatformIssuer')
            ->with('ltiPlatormIssuer', 'ltiClientId')
            ->willReturn(null);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('[1] LTI AGS score publication failed, because registration not found with platform issuer ltiPlatormIssuer and client id ltiClientId');

        $this->subject->send($deliveryExecution);
    }

    /**
     * @dataProvider deliveryExecutionStatusProvider
     */
    public function testSend(string $deliveryExecutionStatus, string $expectedAgsGraderStatus): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('isEligible')->willReturn(true);

        $deliveryExecution = $this->createMock(DeliveryExecution::class);
        $deliveryExecution->method('getId')->willReturn(1);
        $deliveryExecution->method('getStatus')->willReturn($deliveryExecutionStatus);
        $deliveryExecution->method('getTaoTestTakerIdentifier')->willReturn('taoTestTakerIdentifier');
        $deliveryExecution->method('getLtiClientId')->willReturn('ltiClientId');
        $deliveryExecution->method('getLtiPlatformIssuer')->willReturn('ltiPlatormIssuer');
        $deliveryExecution->method('getLtiAgsClaim')->willReturn($this->getLtiAgsClaim());
        $deliveryExecution->method('getDelivery')->willReturn($deliveryMock);

        $registrationMock = $this->createMock(RegistrationInterface::class);
        $this->registrationRepositoryMock
            ->expects($this->once())
            ->method('findByPlatformIssuer')
            ->with('ltiPlatormIssuer', 'ltiClientId')
            ->willReturn($registrationMock);

        $scoreMock = $this->createMock(Score::class);
        $this->scoreFactoryMock
            ->expects($this->once())
            ->method('create')
            ->with([
                'userId' => 'taoTestTakerIdentifier',
                'activityProgress' => ScoreInterface::ACTIVITY_PROGRESS_STATUS_COMPLETED,
                'gradingProgress' => $expectedAgsGraderStatus,
                'scoreGiven' => 1.0,
                'scoreMaximum' => 2.0,
            ])
            ->willReturn($scoreMock);

        $this->ltiAgsClientMock
            ->expects($this->once())
            ->method('publishScore')
            ->with($registrationMock->getIdentifier(), $scoreMock, 'https://platform.com/ags/lineitems/id');

        $this->loggerMock
            ->expects($this->once())
            ->method('info')
            ->with('[1] LTI AGS score publication was successful');

        $this->subject->send($deliveryExecution, 1.0, 2.0);
    }

    /**
     * @dataProvider deliveryExecutionStatusProvider
     */
    public function testSendWhenDeliveryIsNotEligibleForScoring(string $deliveryExecutionStatus): void {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('isEligible')->willReturn(false);

        $deliveryExecution = $this->createMock(DeliveryExecution::class);
        $deliveryExecution->method('getId')->willReturn(1);
        $deliveryExecution->method('getStatus')->willReturn($deliveryExecutionStatus);
        $deliveryExecution->method('getTaoTestTakerIdentifier')->willReturn('taoTestTakerIdentifier');
        $deliveryExecution->method('getLtiClientId')->willReturn('ltiClientId');
        $deliveryExecution->method('getLtiPlatformIssuer')->willReturn('ltiPlatormIssuer');
        $deliveryExecution->method('getLtiAgsClaim')->willReturn($this->getLtiAgsClaim());
        $deliveryExecution->method('getDelivery')->willReturn($deliveryMock);

        $registrationMock = $this->createMock(RegistrationInterface::class);
        $this->registrationRepositoryMock
            ->expects($this->once())
            ->method('findByPlatformIssuer')
            ->with('ltiPlatormIssuer', 'ltiClientId')
            ->willReturn($registrationMock);

        $scoreMock = $this->createMock(Score::class);
        $this->scoreFactoryMock
            ->expects($this->once())
            ->method('create')
            ->with([
                'userId' => 'taoTestTakerIdentifier',
                'activityProgress' => ScoreInterface::ACTIVITY_PROGRESS_STATUS_COMPLETED,
                'gradingProgress' => ScoreInterface::GRADING_PROGRESS_STATUS_FULLY_GRADED,
                'scoreGiven' => 1.0,
                'scoreMaximum' => 2.0,
            ])
            ->willReturn($scoreMock);

        $this->ltiAgsClientMock
            ->expects($this->once())
            ->method('publishScore')
            ->with($registrationMock->getIdentifier(), $scoreMock, 'https://platform.com/ags/lineitems/id');
        $this->loggerMock
            ->expects($this->once())
            ->method('info')
            ->with('[1] LTI AGS score publication was successful');

        $this->subject->send($deliveryExecution, 1.0, 2.0);
    }

    public function testSendOnFailure(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('isEligible')->willReturn(true);

        $deliveryExecution = $this->createMock(DeliveryExecution::class);
        $deliveryExecution->method('getId')->willReturn(1);
        $deliveryExecution->method('getStatus')->willReturn('status');
        $deliveryExecution->method('getTaoTestTakerIdentifier')->willReturn('taoTestTakerIdentifier');
        $deliveryExecution->method('getLtiClientId')->willReturn('ltiClientId');
        $deliveryExecution->method('getLtiPlatformIssuer')->willReturn('ltiPlatormIssuer');
        $deliveryExecution->method('getLtiAgsClaim')->willReturn($this->getLtiAgsClaim());
        $deliveryExecution->method('getDelivery')->willReturn($deliveryMock);

        $registrationMock = $this->createMock(RegistrationInterface::class);
        $this->registrationRepositoryMock
            ->expects($this->once())
            ->method('findByPlatformIssuer')
            ->with('ltiPlatormIssuer', 'ltiClientId')
            ->willReturn($registrationMock);

        $scoreMock = $this->createMock(Score::class);
        $this->scoreFactoryMock
            ->expects($this->once())
            ->method('create')
            ->with([
                'userId' => 'taoTestTakerIdentifier',
                'activityProgress' => ScoreInterface::ACTIVITY_PROGRESS_STATUS_COMPLETED,
                'gradingProgress' => ScoreInterface::GRADING_PROGRESS_STATUS_PENDING_MANUAL,
                'scoreGiven' => 1.0,
                'scoreMaximum' => 2.0,
            ])
            ->willReturn($scoreMock);

        $this->ltiAgsClientMock
            ->expects($this->once())
            ->method('publishScore')
            ->with($registrationMock->getIdentifier(), $scoreMock, 'https://platform.com/ags/lineitems/id')
            ->willThrowException(new LtiAgsClientException('reason'));

        $this->loggerMock
            ->expects($this->once())
            ->method('error')
            ->with('[1] LTI AGS score publication failed: reason');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('[1] LTI AGS score publication failed: reason');

        $this->subject->send($deliveryExecution, 1.0, 2.0);
    }

    public function deliveryExecutionStatusProvider(): array
    {
        return [
            [DeliveryExecution::STATUS_ERROR, ScoreInterface::GRADING_PROGRESS_STATUS_FAILED],
            [DeliveryExecution::STATUS_SUBMITTED, ScoreInterface::GRADING_PROGRESS_STATUS_FULLY_GRADED],
            [DeliveryExecution::STATUS_PENDING, ScoreInterface::GRADING_PROGRESS_STATUS_PENDING_MANUAL],
            [DeliveryExecution::STATUS_CALCULATION, ScoreInterface::GRADING_PROGRESS_STATUS_PENDING_MANUAL],
            ['unknownStatus', ScoreInterface::GRADING_PROGRESS_STATUS_PENDING_MANUAL],
        ];
    }

    private function getLtiAgsClaim(bool $hasWriteScope = true): array
    {
        return [
            'scope' => [
                'https://purl.imsglobal.org/spec/lti-ags/scope/lineitem',
                'https://purl.imsglobal.org/spec/lti-ags/scope/result.readonly',
                $hasWriteScope ? 'https://purl.imsglobal.org/spec/lti-ags/scope/score' : null,
            ],
            'lineitems' => 'https://platform.com/ags/lineitems',
            'lineitem' => 'https://platform.com/ags/lineitems/id',
        ];
    }
}