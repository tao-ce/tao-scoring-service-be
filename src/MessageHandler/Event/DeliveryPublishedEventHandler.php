<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Event;

use App\Domain\Entity\Delivery;
use App\Qti\AssessmentTest\Collection\AssessmentTestCollection;
use App\Qti\AssessmentTest\Exception\AssessmentTestCollectionException;
use App\Qti\AssessmentTest\Package\Processor\DeliveryPackageProcessor;
use OAT\Library\GraderMessengerBridge\Message\Event\DeliveryPublishedEvent;
use OAT\Library\GraderMessengerBridge\Message\Event\DeliveryPublishedEventInterface;
use App\Gateway\Exception\TaoGatewayException;
use App\MessageHandler\AbstractMessageHandler;
use App\Qti\AssessmentTest\AssessmentTestProcessor;
use App\Qti\AssessmentTest\Exception\AssessmentTestProcessorException;
use App\Qti\AssessmentTest\Package\Processor\Exception\DeliveryPackageProcessingException;
use App\Scoring\Registry\ScoringEngineRegistry;
use App\Service\Delivery\DeliveryCreator;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Throwable;

class DeliveryPublishedEventHandler extends AbstractMessageHandler
{
    public function __construct(
        private DeliveryCreator $deliveryCreator,
        private AssessmentTestProcessor $assessmentTestProcessor,
        private ScoringEngineRegistry $scoringEngineRegistry,
        private DeliveryPackageProcessor $deliveryPackageProcessor,
        Connection $connection,
        LoggerInterface $logger
    ) {
        parent::__construct($connection, $logger);
    }

    /**
     * @param DeliveryPublishedEventInterface $message
     * @throws UnrecoverableMessageHandlingException
     * @throws DeliveryPackageProcessingException
     * @throws AssessmentTestCollectionException
     * @throws TaoGatewayException
     */
    final public function handleMessage($message): void
    {
        $tenantId = $message->getTenantId();

        try {
            $assessmentTestCollection = $this->processMessage($message, $tenantId);
            $assessmentTest = $assessmentTestCollection->getDefaultTest();
        } catch (DeliveryPackageProcessingException|AssessmentTestCollectionException $exception) {
            $this->logger->info(
                sprintf(
                    '[T:%s] Processing of delivery `%s` has been cancelled: %s',
                    $tenantId,
                    $message->getDeliveryId(),
                    $exception->getMessage()
                )
            );

            return;
        }

        $delivery = $this->createDelivery(
            $message->getDeliveryId(),
            $assessmentTest->getTitle(),
            $assessmentTest->getId(),
            $tenantId,
            $message->getLocale(),
            $this->scoringEngineRegistry->getEligibleEnginesForTests($assessmentTestCollection),
        );

        try {
            $this->assessmentTestProcessor->process($assessmentTestCollection, $delivery);
        } catch (AssessmentTestProcessorException $exception) {
            throw new UnrecoverableMessageHandlingException(
                $exception->getMessage(),
                $exception->getCode(),
                $exception
            );
        }
    }

    /** @param DeliveryPublishedEvent $message */
    protected function processMessage(
        DeliveryPublishedEventInterface $message,
        string $tenantId
    ): AssessmentTestCollection {
        return $this->deliveryPackageProcessor->process(
            $message->getDeliveryId(),
            $tenantId
        );
    }

    /**
     * @throws UnrecoverableMessageHandlingException
     */
    private function createDelivery(
        string $taoDeliveryId,
        string $testTitle,
        string $testQtiIdentifier,
        string $tenantId,
        ?string $defaultLocale,
        array $eligibleEngines
    ): Delivery {
        try {
            return $this->deliveryCreator->createDelivery(
                $taoDeliveryId,
                $testTitle,
                $testQtiIdentifier,
                $tenantId,
                $defaultLocale,
                $eligibleEngines
            );
        } catch (Throwable $exception) {
            $errorMessage = sprintf(
                '[T:%s] Unable to save entity `%s` to database: %s',
                $tenantId,
                $taoDeliveryId,
                $exception->getMessage()
            );

            $this->logger->error($errorMessage);

            throw new UnrecoverableMessageHandlingException($errorMessage);
        }
    }
}
