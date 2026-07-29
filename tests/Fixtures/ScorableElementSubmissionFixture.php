<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures;

use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableElementSubmission;
use App\Domain\ValueObject\TaskType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use LogicException;
class ScorableElementSubmissionFixture extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [
            ScorableItemFixture::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        $this->loadSubmissions('scorable-item-earliest-submission-%d', 'first_scorer', $manager);
        sleep(3);
        $this->loadSubmissions('scorable-item-latest-submission-%d','second_scorer', $manager);
        sleep(2);
        $this->loadSubmissions('scorable-item-last-submission-%d','second_scorer', $manager);
        sleep(3);

        $manager->flush();
    }

    private function loadSubmissions(string $reference, string $scorerId, ObjectManager $manager): void {

        for ($i = 0; $i < 5; $i++) {

            $scorableItem = $this->getScorableItem($i);

            $ScorableElementSubmission = new ScorableElementSubmission(
                $scorerId,
                TaskType::scoring(),
                [
                    ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                    ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
                ],
                false, false, false
            );

            $ScorableElementSubmission->setScorableItem($scorableItem);

            $this->setReference(
                sprintf($reference, $i),
                $ScorableElementSubmission
            );

            $manager->persist($scorableItem);
            $manager->persist($ScorableElementSubmission);
        }
    }
    private function getScorableItem($suffix): ScorableItem
    {
        return $this->getScorableItemFromReference(
            sprintf('scorable-item-with-submission-%d', $suffix)
        );
    }

    private function getScorableItemFromReference(string $reference): ScorableItem
    {
        $scorableItem = $this->getReference($reference, ScorableItem::class);

        if (!$scorableItem instanceof ScorableItem) {
            throw new LogicException();
        }

        return $scorableItem;
    }
}
