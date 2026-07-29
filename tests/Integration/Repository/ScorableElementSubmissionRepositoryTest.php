<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableElementSubmission;
use App\Domain\ValueObject\TaskType;
use App\Repository\ScorableElementSubmissionRepository;
use App\Tests\Fixtures\ScorableElementSubmissionFixture;
use App\Tests\Fixtures\SubmittedDeliveryExecutionFixture;
use App\Tests\Traits\DatabaseTestingTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ScorableElementSubmissionRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private ScorableElementSubmissionRepository $subject;
    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->addFixture(self::getContainer()->get(ScorableElementSubmissionFixture::class));
        $this->executeFixtures();

        $this->subject = self::getContainer()->get(ScorableElementSubmissionRepository::class);
    }

    public function testRemoveUserScoresForDeliveryExecution(): void
    {
        self::markTestSkipped('Not supported USING statement in SQLite');

        /** @var DeliveryExecution $deliveryExecution */
        $deliveryExecution = $this->getFixtureByReference(
            SubmittedDeliveryExecutionFixture::SUBMITTED_DELIVERY_EXECUTION_REFERENCE_2,
        DeliveryExecution::class
        );

        $fixturesEarliest = $this->getSubmissionsFixtures(5, 'scorable-item-earliest-submission-%d');
        $fixturesLatest = $this->getSubmissionsFixtures(5, 'scorable-item-latest-submission-%d');

        $earliestIds = array_map(function($fixture) { return $fixture->getId();}, $fixturesEarliest);
        $latestIds = array_map(function($fixture) { return $fixture->getId();}, $fixturesLatest);
        
        $allIds = array_merge($earliestIds, $latestIds);

        $submissionsAll = $this->subject->findBy(['id' => $allIds]);
        self::assertCount(count($allIds), $submissionsAll);

        $submissionsEarliest = $this->subject->findBy(['id' => $earliestIds]);
        self::assertCount(count(array_keys($fixturesEarliest)), $submissionsEarliest);

        $submissionsLatest = $this->subject->findBy(['id' => $latestIds]);
        self::assertCount(count(array_keys($fixturesLatest)), $submissionsLatest);

        $firstScorerId = 'first_scorer';
        $this->subject->removeUserScoresForDeliveryExecution($firstScorerId, $deliveryExecution);

        $submissionsAll = $this->subject->findBy(['id' => $allIds]);
        self::assertCount(5, $submissionsAll);

        $secondScorerId = 'second_scorer';
        $this->subject->removeUserScoresForDeliveryExecution($secondScorerId, $deliveryExecution);

        $submissionsAll = $this->subject->findBy(['id' => $allIds]);
        self::assertCount(0, $submissionsAll);
    }

    public function testFindNewestScorableItemsSubmissions(): void
    {
        /** @var DeliveryExecution $deliveryExecution */
        $deliveryExecution = $this->getFixtureByReference(
            SubmittedDeliveryExecutionFixture::SUBMITTED_DELIVERY_EXECUTION_REFERENCE_2,
            DeliveryExecution::class
        );

        $scorableItems = $deliveryExecution->getScorableItems();
        $submissions = $this->subject->findNewestScorableItemsSubmissions($scorableItems);
        $submissionsIds = array_map(function($submission) { return $submission->getId();}, $submissions);
        $fixturesLast = $this->getSubmissionsFixtures(5, 'scorable-item-last-submission-%d');
        $lastIds = array_map(function($fixture) { return $fixture->getId();}, $fixturesLast);

        self::assertCount(count($fixturesLast), $submissions);
        self::assertEqualsCanonicalizing($lastIds, $submissionsIds);
    }

    public function testFindAllScorableElementsSubmissions(): void
    {
        /** @var DeliveryExecution $deliveryExecution */
        $deliveryExecution = $this->getFixtureByReference(
            SubmittedDeliveryExecutionFixture::SUBMITTED_DELIVERY_EXECUTION_REFERENCE_2,
            DeliveryExecution::class
        );

        $scorableItems = $deliveryExecution->getScorableItems();
        $submissions = $this->subject->findAllScorableItemsSubmissions($scorableItems, TaskType::scoring());
        $submissionsIds = array_map(function($submission) { return $submission->getId();}, $submissions->toArray());

        $fixturesEarliest = $this->getSubmissionsFixtures(5, 'scorable-item-earliest-submission-%d');
        $fixturesLatest = $this->getSubmissionsFixtures(5, 'scorable-item-latest-submission-%d');
        $fixturesLast = $this->getSubmissionsFixtures(5, 'scorable-item-last-submission-%d');

        $earliestIds = array_map(function($fixture) { return $fixture->getId();}, $fixturesEarliest);
        $latestIds = array_map(function($fixture) { return $fixture->getId();}, $fixturesLatest);
        $lastIds = array_map(function($fixture) { return $fixture->getId();}, $fixturesLast);

        $allIds = array_merge($earliestIds, $latestIds, $lastIds);

        self::assertCount(count($allIds), $submissions);
        self::assertEqualsCanonicalizing($allIds, $submissionsIds);
    }

    private function getSubmissionsFixtures(int $limit, string $reference): array
    {
        $submissions = [];

        for ($i = 0; $i < $limit; $i++) {
            $submission = $this->getSubmissionByReference(sprintf($reference, $i));
            $submissions[$submission->getId()] = $submission;
        }

        return $submissions;
    }

    private function getSubmissionByReference(string $reference): ScorableElementSubmission
    {
        return $this->getFixtureByReference($reference, ScorableElementSubmission::class);
    }
}
