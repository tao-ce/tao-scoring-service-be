<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler\Command;

use App\Ags\AgsScoreSender;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\DeliveryExecutionNotFoundException;
use App\Domain\Message\Command\SendAgsScoresCommand;
use App\MessageHandler\Command\SendAgsScoresCommandHandler;
use App\Qti\AssessmentResult\Extractor\ExtractedScore;
use App\Qti\AssessmentResult\Extractor\ScoreExtractor;
use App\Qti\AssessmentResult\Update\Calculation\AssessmentResultCalculator;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Xml\AssessmentResultXmlParser;
use App\Repository\DeliveryExecutionRepository;
use Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use qtism\data\results\AssessmentResult;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

final class SendAgsScoresCommandHandlerTest extends TestCase
{
    private const DELIVERY_EXECUTION_ID = 1;

    private MockObject|DeliveryExecutionRepository $deliveryExecutionRepositoryMock;
    private MockObject|AssessmentResultXmlParser $assessmentResultXmlParserMock;
    private MockObject|AssessmentResultCalculator $assessmentResultCalculatorMock;
    private MockObject|ScoreExtractor $scoreExtractorMock;
    private MockObject|AgsScoreSender $agsScoreSenderMock;
    private MockObject|LoggerInterface $loggerMock;

    private SendAgsScoresCommandHandler $sendAgsScoresCommandHandler;

    public function setUp(): void
    {
        $this->deliveryExecutionRepositoryMock = $this->createMock(DeliveryExecutionRepository::class);
        $this->assessmentResultXmlParserMock = $this->createMock(AssessmentResultXmlParser::class);
        $this->assessmentResultCalculatorMock = $this->createMock(AssessmentResultCalculator::class);
        $this->scoreExtractorMock = $this->createMock(ScoreExtractor::class);
        $this->agsScoreSenderMock = $this->createMock(AgsScoreSender::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->sendAgsScoresCommandHandler = new SendAgsScoresCommandHandler(
            $this->deliveryExecutionRepositoryMock,
            $this->assessmentResultXmlParserMock,
            $this->assessmentResultCalculatorMock,
            $this->scoreExtractorMock,
            $this->agsScoreSenderMock,
            $this->loggerMock
        );
    }

    public function testUnableToFindDeliveryExecution(): void
    {
        $message = sprintf('Unable to find Delivery Execution with ID `%d`', self::DELIVERY_EXECUTION_ID);

        $this->expectException(DeliveryExecutionNotFoundException::class);
        $this->expectExceptionMessage($message);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('find')
            ->with(self::DELIVERY_EXECUTION_ID)
            ->willReturn(null);

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with($message, []);

        $this->handleMessage();
    }

    public function testAGSClaimIsNotDefined(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock
            ->expects(self::once())
            ->method('getLtiAgsClaim')
            ->willReturn([]);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('find')
            ->with(self::DELIVERY_EXECUTION_ID)
            ->willReturn($deliveryExecutionMock);

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with(
                sprintf('AGS claim is not defined for the Delivery Execution with ID %d', self::DELIVERY_EXECUTION_ID),
                []
            );

        $this->handleMessage();
    }

    public function testUnableToRecalculateResults(): void
    {
        $this->expectException(UnrecoverableMessageHandlingException::class);
        $this->expectExceptionMessage('Error');

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock
            ->expects(self::once())
            ->method('getLtiAgsClaim')
            ->willReturn(['scope' => true]);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('find')
            ->with(self::DELIVERY_EXECUTION_ID)
            ->willReturn($deliveryExecutionMock);

        $this->assessmentResultCalculatorMock
            ->expects(self::once())
            ->method('recalculateResults')
            ->with($deliveryExecutionMock, false)
            ->willThrowException(new Exception('Error'));

        $this->loggerMock
            ->expects(self::once())
            ->method('error')
            ->with(
                sprintf('Unable to recalculate results for %d delivery execution', self::DELIVERY_EXECUTION_ID),
                []
            );

        $this->handleMessage();
    }

    public function testSendingAGS(): void
    {
        $extractedScoreMock = new ExtractedScore();

        $assessmentResultMock = $this->createMock(AssessmentResult::class);

        $assessmentResultUpdateMock = $this->createMock(AssessmentResultUpdate::class);

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $deliveryExecutionMock
            ->expects(self::once())
            ->method('getLtiAgsClaim')
            ->willReturn(['scope' => true]);

        $deliveryExecutionMock
            ->expects(self::once())
            ->method('getAssessmentResultPath')
            ->willReturn('/path');

        $deliveryExecutionMock
            ->expects(self::once())
            ->method('getId')
            ->willReturn(self::DELIVERY_EXECUTION_ID);

        $deliveryExecutionMock
            ->expects(self::once())
            ->method('isAppeal')
            ->willReturn(false);

        $this->deliveryExecutionRepositoryMock
            ->expects(self::once())
            ->method('find')
            ->with(self::DELIVERY_EXECUTION_ID)
            ->willReturn($deliveryExecutionMock);

        $this->assessmentResultCalculatorMock
            ->expects(self::once())
            ->method('recalculateResults')
            ->with($deliveryExecutionMock, false)
            ->willReturn($assessmentResultUpdateMock);

        $this->assessmentResultXmlParserMock
            ->expects(self::once())
            ->method('parse')
            ->with('/path')
            ->willReturn($assessmentResultMock);

        $this->scoreExtractorMock
            ->expects(self::once())
            ->method('extract')
            ->with($assessmentResultMock, $assessmentResultUpdateMock)
            ->willReturn($extractedScoreMock);

        $this->agsScoreSenderMock
            ->expects(self::once())
            ->method('send')
            ->with($deliveryExecutionMock, 0, 0);

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with(
                sprintf('Done sending AGS scores for Delivery Execution with ID `%d`', self::DELIVERY_EXECUTION_ID),
                []
            );

        $this->handleMessage();
    }

    private function handleMessage(): void
    {
        $this->sendAgsScoresCommandHandler->__invoke(
            new SendAgsScoresCommand(self::DELIVERY_EXECUTION_ID)
        );
    }
}
