<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableElementSchedule;
use Carbon\Carbon;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use LogicException;

class ScorableItemFixture extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [
            DeliveryExecutionFixture::class,
            SubmittedDeliveryExecutionFixture::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        $pendingDeliveryExecution = $this->getDeliveryExecution(1);
        $scoredDeliveryExecution = $this->getDeliveryExecution(2);
        $failedDeliveryExecution = $this->getDeliveryExecution(3);
        $mixedDeliveryExecution = $this->getDeliveryExecution(4);
        $scheduleDeliveryExecution = $this->getDeliveryExecution(5);
        $submittedDeliveryExecution = $this->getDeliveryExecutionFromReference(SubmittedDeliveryExecutionFixture::SUBMITTED_DELIVERY_EXECUTION_REFERENCE);

        $this->loadScorableItemsForDeliveryExecution(
            [
                ScorableItem::STATUS_SCHEDULED => 0,
                ScorableItem::STATUS_PENDING => 1,
                ScorableItem::STATUS_SCORED => 0,
                ScorableItem::STATUS_FAILED => 0,
            ],
            $pendingDeliveryExecution,
            $manager
        );

        $this->loadScorableItemsForDeliveryExecution(
            [
                ScorableItem::STATUS_SCHEDULED => 0,
                ScorableItem::STATUS_PENDING => 0,
                ScorableItem::STATUS_SCORED => 1,
                ScorableItem::STATUS_FAILED => 0,
            ],
            $scoredDeliveryExecution,
            $manager
        );

        $this->loadScorableItemsForDeliveryExecution(
            [
                ScorableItem::STATUS_SCHEDULED => 0,
                ScorableItem::STATUS_PENDING => 0,
                ScorableItem::STATUS_SCORED => 0,
                ScorableItem::STATUS_FAILED => 1,
            ],
            $failedDeliveryExecution,
            $manager
        );

        $this->loadScorableItemsForDeliveryExecution(
            [
                ScorableItem::STATUS_SCHEDULED => 1,
                ScorableItem::STATUS_PENDING => 1,
                ScorableItem::STATUS_SCORED => 1,
                ScorableItem::STATUS_FAILED => 1,
            ],
            $mixedDeliveryExecution,
            $manager
        );

        $this->loadScorableItemsForDeliveryExecution(
            [
                ScorableItem::STATUS_SCHEDULED => 1,
                ScorableItem::STATUS_PENDING => 0,
                ScorableItem::STATUS_SCORED => 0,
                ScorableItem::STATUS_FAILED => 0,
            ],
            $scheduleDeliveryExecution,
            $manager
        );

        $this->loadScorableItemsForDeliveryExecution(
            [
                ScorableItem::STATUS_SCHEDULED => 0,
                ScorableItem::STATUS_PENDING => 0,
                ScorableItem::STATUS_SCORED => 1,
                ScorableItem::STATUS_FAILED => 0,
            ],
            $submittedDeliveryExecution,
            $manager
        );

        // For ScorableItemSubmissions
        $submittedDeliveryExecution2 = $this->getDeliveryExecutionFromReference(
            SubmittedDeliveryExecutionFixture::SUBMITTED_DELIVERY_EXECUTION_REFERENCE_2
        );

        $this->loadScorableItemsWithSubmissions(
            $submittedDeliveryExecution2,
            $manager
        );

        $manager->flush();
    }

    private function loadScorableItemsWithSubmissions(
        DeliveryExecution $deliveryExecution,
        ObjectManager $manager
    ) {
        for ($i = 0; $i < 5; $i++) {

            $reference = sprintf('scorable-item-with-submission-%d', $i);
            $scorableItem = new ScorableItem($reference);
            $scorableItem->setStatus(ScorableItem::STATUS_SCORED);

            $scorableItem->setDeliveryExecution($deliveryExecution);
            $deliveryExecution->addScorableItem($scorableItem);

            $manager->persist($scorableItem);
            $manager->persist($deliveryExecution);

            $this->setReference(
                $reference,
                $scorableItem
            );
        }
    }

    private function loadScorableItemsForDeliveryExecution(
        array $setup,
        DeliveryExecution $deliveryExecution,
        ObjectManager $manager
    ) {
        foreach ($setup as $status => $limit) {
            for ($i = 0; $i < $limit; $i++) {
                $scorableItem = new ScorableItem(sprintf('scorable-item-%d', $i));
                $scorableItem->setStatus($status);

                if(ScorableItem::STATUS_SCHEDULED === $status) {
                    $this->loadScorableElementScheduleForScorableItem($scorableItem);
                }

                $scorableItem->setDeliveryExecution($deliveryExecution);
                $deliveryExecution->addScorableItem($scorableItem);

                $manager->persist($scorableItem);
                $manager->persist($deliveryExecution);
            }
        }

        return;
    }

    private function loadScorableElementScheduleForScorableItem(ScorableItem $scorableItem)
    {
        $scorableItemSchedule = new ScorableElementSchedule('manual', Carbon::now());
        $scorableItemSchedule->setScorableItem($scorableItem);
        $scorableItem->addScorableElementSchedule($scorableItemSchedule);
    }

    private function getDeliveryExecution($suffix): DeliveryExecution
    {
        return $this->getDeliveryExecutionFromReference(
            sprintf('%s_%s', DeliveryExecutionFixture::DELIVERY_EXECUTION_REFERENCE_PREFIX, $suffix)
        );
    }

    private function getDeliveryExecutionFromReference(string $reference): DeliveryExecution
    {
        $deliveryExecution = $this->getReference($reference, DeliveryExecution::class);

        if (!$deliveryExecution instanceof DeliveryExecution) {
            throw new LogicException();
        }

        return $deliveryExecution;
    }
}
