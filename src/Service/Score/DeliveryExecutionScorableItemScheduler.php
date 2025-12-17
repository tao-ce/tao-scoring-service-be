<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Score;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\Exception\ProcessingRuleGetterException;
use App\Domain\ValueObject\ResponseHandler\ScheduleProcessingRule;
use App\Factory\ScorableItemScheduleFactory;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Service\ResponseHandler\ProcessingRule\ProcessingRuleGetter;
use Carbon\Carbon;
use DateTimeInterface;
use Psr\Log\LoggerInterface;

class DeliveryExecutionScorableItemScheduler
{
    private ProcessingRuleGetter $processingRuleGetter;
    private ScorableItemScheduleFactory $scheduleFactory;
    private LoggerInterface $logger;

    public function __construct(
        ProcessingRuleGetter $processingRuleGetter,
        ScorableItemScheduleFactory $scheduleFactory,
        LoggerInterface $logger
    ) {
        $this->processingRuleGetter = $processingRuleGetter;
        $this->scheduleFactory = $scheduleFactory;
        $this->logger = $logger;
    }

    public function schedule(
        DeliveryExecution $deliveryExecution,
        AssessmentItemInterface $item
    ): void {
        $scorableItem = $deliveryExecution->getScorableItemById($item->getIdentifier());
        if (null === $scorableItem) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Item `%s` cannot be schedule because it does not exist',
                    $deliveryExecution->getTenantId(),
                    $item->getIdentifier()
                )
            );

            return;
        }

        if ($scorableItem->getScorableItemSchedulesCount()) {
            $this->logger->info(
                sprintf(
                    '[T:%s] Item `%s` cannot be schedule because it is already scheduled',
                    $deliveryExecution->getTenantId(),
                    $item->getIdentifier()
                )
            );
            return;
        }

        try {
            $scheduleProcessingRules = $this->processingRuleGetter->getScheduleProcessingRulesFrom(
                $deliveryExecution,
                $item
            );
        } catch (ProcessingRuleGetterException $processingRuleGetterException) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Item `%s` cannot be schedule: %s',
                    $deliveryExecution->getTenantId(),
                    $item->getIdentifier(),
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
                        $item->getIdentifier(),
                        $engineName
                    )
                );

                continue;
            }

            $this->scheduleItem(
                $deliveryExecution,
                $scorableItem,
                $scheduleProcessingRule->getDateTime(),
                $engineName
            );
        }
    }

    private function scheduleItem(
        DeliveryExecution $deliveryExecution,
        ScorableItem $scorableItem,
        DateTimeInterface $dateTime,
        string $engineName,
    ): void {
        $scorableItem->setStatus(ScorableItem::STATUS_SCHEDULED);

        $scorableItemSchedule = $this->scheduleFactory->createScorableItemSchedule(
            $scorableItem,
            $engineName,
            $dateTime
        );
        
        $scorableItem->addScorableItemSchedule($scorableItemSchedule);

        $this->logger->debug(
            sprintf(
                '[T:%s] Item `%s` was scheduled for the date: %s',
                $deliveryExecution->getTenantId(),
                $scorableItem->getQtiIdentifier(),
                $dateTime->format(DateTimeInterface::RFC3339)
            )
        );
    }
}
