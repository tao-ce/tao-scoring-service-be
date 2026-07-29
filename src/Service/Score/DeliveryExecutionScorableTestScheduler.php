<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Score;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableTest;
use App\Domain\Exception\ProcessingRuleGetterException;
use App\Domain\ValueObject\ResponseHandler\ScheduleProcessingRule;
use App\Factory\ScorableElementScheduleFactory;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Service\ResponseHandler\ProcessingRule\ProcessingRuleGetter;
use DateTimeInterface;
use Psr\Log\LoggerInterface;

class DeliveryExecutionScorableTestScheduler
{
    public function __construct(
        private readonly ProcessingRuleGetter $processingRuleGetter,
        private readonly ScorableElementScheduleFactory $scheduleFactory,
        private readonly LoggerInterface $logger
    ) { }

    public function schedule(
        DeliveryExecution $deliveryExecution,
        AssessmentTestInterface $assessmentTest
    ): void {
        $scorableTest = $deliveryExecution->getScorableTest();

        if (null === $scorableTest) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Test `%s` cannot be schedule because it does not exist',
                    $deliveryExecution->getTenantId(),
                    $assessmentTest->getIdentifier()
                )
            );

            return;
        }

        if ($assessmentTest->getIdentifier() !== $scorableTest->getTestIdentifier()) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Test `%s` cannot be schedule because it does not match ScorableTest',
                    $deliveryExecution->getTenantId(),
                    $assessmentTest->getIdentifier()
                )
            );

            return;
        }

        if ($scorableTest->getScorableElementSchedulesCount()) {
            $this->logger->info(
                sprintf(
                    '[T:%s] Test `%s` cannot be schedule because it is already scheduled',
                    $deliveryExecution->getTenantId(),
                    $assessmentTest->getIdentifier()
                )
            );
            return;
        }

        try {
            $scheduleProcessingRules = $this->processingRuleGetter->getScheduleProcessingRulesFromTest(
                $deliveryExecution,
                $assessmentTest
            );
        } catch (ProcessingRuleGetterException $processingRuleGetterException) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Test `%s` cannot be schedule: %s',
                    $deliveryExecution->getTenantId(),
                    $assessmentTest->getIdentifier(),
                    $processingRuleGetterException->getMessage()
                )
            );

            return;
        }

        /** @var ScheduleProcessingRule $scheduleProcessingRule */
        foreach ($scheduleProcessingRules->getAll() as $engineName => $scheduleProcessingRule) {

            if (!$scheduleProcessingRule || $scheduleProcessingRule->isEmpty()) {
                $this->logger->debug(
                    sprintf(
                        '[T:%s] Item `%s` cannot be schedule for engine %s, schedule is NULL',
                        $deliveryExecution->getTenantId(),
                        $assessmentTest->getIdentifier(),
                        $engineName
                    )
                );

                continue;
            }

            $this->scheduleTest(
                $deliveryExecution,
                $scorableTest,
                $scheduleProcessingRule->getDateTime(),
                $engineName
            );
        }
    }

    private function scheduleTest(
        DeliveryExecution $deliveryExecution,
        ScorableTest $scorableTest,
        DateTimeInterface $dateTime,
        string $engineName,
    ): void {
        $scorableTest->setStatus(ScorableTest::STATUS_SCHEDULED);

        $scorableTestSchedule = $this->scheduleFactory->createScorableTestSchedule(
            $scorableTest,
            $engineName,
            $dateTime
        );

        $scorableTest->addScorableElementSchedule($scorableTestSchedule);

        $this->logger->debug(
            sprintf(
                '[T:%s] Test `%s` was scheduled for the date: %s',
                $deliveryExecution->getTenantId(),
                $scorableTest->getTestIdentifier(),
                $dateTime->format(DateTimeInterface::RFC3339)
            )
        );
    }
}
