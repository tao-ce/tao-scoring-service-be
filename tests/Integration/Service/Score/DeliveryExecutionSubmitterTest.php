<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Service\Score;

use App\Domain\Entity\DeliveryExecution;
use App\Service\Assessment\AssessmentItemsGetter;
use App\Service\DeliveryExecution\DeliveryExecutionStorer;
use App\Service\ItemProcessor\DeliveryExecutionItemProcessor;
use App\Service\Score\DeliveryExecutionSubmitter;
use App\Tests\Fixtures\DeliveryExecutionFixture;
use App\Tests\Fixtures\ResponseHandlerFixture;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\FileTestingTrait;
use App\Tests\Traits\LoggerTestingTrait;
use Monolog\Logger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DeliveryExecutionSubmitterTest extends KernelTestCase
{
    use FileTestingTrait;
    use LoggerTestingTrait;
    use DatabaseTestingTrait;

    private AssessmentItemsGetter $assessmentItemsGetter;
    private DeliveryExecutionItemProcessor $deliveryExecutionItemProcessor;
    private DeliveryExecutionStorer $deliveryExecutionStorer;
    private DeliveryExecutionSubmitter $deliveryExecutionSubmitter;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());
        $this->setUpTestLogHandler();
        $this->setUpFileTesting(static::getContainer(), __DIR__ . '/../../../Resources/qti-deliveries');

        $this->addFixture(self::getContainer()->get(DeliveryExecutionFixture::class));
        $this->addFixture(self::getContainer()->get(ResponseHandlerFixture::class));
        $this->executeFixtures();

        $this->assessmentItemsGetter = self::getContainer()->get(AssessmentItemsGetter::class);
        $this->deliveryExecutionItemProcessor = self::getContainer()->get(DeliveryExecutionItemProcessor::class);
        $this->deliveryExecutionStorer = self::getContainer()->get(DeliveryExecutionStorer::class);
        $this->deliveryExecutionSubmitter = self::getContainer()->get('app.solar_delivery_execution_submitter');
    }

    public function testSubmit(): void
    {
        /** @var DeliveryExecution $deliveryExecution */
        $deliveryExecution = $this->getFixtureByReference('deliveryExecution_1', DeliveryExecution::class);
        $this->prepareDeliveryExecution($deliveryExecution);
        $this->testLogHandler->clear();

        $this->deliveryExecutionSubmitter->submit($deliveryExecution);

        $this->assertLogs($deliveryExecution);
        self::assertCount(9, $this->testLogHandler->getRecords());
    }

    private function assertLogs(DeliveryExecution $deliveryExecution): void
    {
        $this->hasLogRecordMessageWithTenant(
            $deliveryExecution,
            sprintf(
                'Results have been extracted from path `%s`',
                $deliveryExecution->getAssessmentResultPath()
            )
        );

        $this->hasLogRecordMessageWithTenant(
            $deliveryExecution,
            sprintf(
                '%d items for external scoring have been extracted from delivery `%s`',
                $deliveryExecution->getScorableItems()->count(),
                $deliveryExecution->getDelivery()->getTaoIdentifier()
            )
        );

        foreach (['item-1', 'item-2', 'item-7'] as $itemIdentifier) {
            $this->hasLogRecordMessageWithTenant(
                $deliveryExecution,
                sprintf(
                    'Item `%s` will be sent to `App\Scoring\Engine\ManualScoringEngine`',
                    $itemIdentifier
                )
            );
        }

        foreach (['item-4'] as $itemIdentifier) {
            $this->hasLogRecordMessageWithTenant(
                $deliveryExecution,
                sprintf(
                    'Item `%s` will not be submitted: Scorable Element `%s` has no schedule status',
                    $itemIdentifier,
                    $itemIdentifier
                )
            );
        }
    
        $this->assertHasLogRecordWithMessage('Flushing responses for engine: manual', Logger::DEBUG);

        $this->hasLogRecordMessageWithTenant(
            $deliveryExecution,
            sprintf(
                'Status of delivery execution `%s` has been changed from `pending` to `sent`',
                $deliveryExecution->getTaoIdentifier()
            )
        );
    }

    private function hasLogRecordMessageWithTenant(DeliveryExecution $deliveryExecution, string $message): void
    {
        $this->assertHasLogRecordWithMessage(
            sprintf(
                '[T:%s] %s',
                $deliveryExecution->getTenantId(),
                $message
            ),
            Logger::DEBUG
        );
    }

    private function prepareDeliveryExecution(DeliveryExecution $deliveryExecution): void
    {
        $assessmentResultPath = sprintf(
            '%s.xml',
            $deliveryExecution->getTaoIdentifier()
        );
        $deliveryExecution->setAssessmentResultPath($assessmentResultPath);

        $this->addCompilePackage($deliveryExecution->getDelivery()->getTaoIdentifier());
        $this->addResultPackage($assessmentResultPath);
        $this->createScorableItems($deliveryExecution);
    }

    private function createScorableItems(DeliveryExecution $deliveryExecution): void
    {
        $scorableItems = $this->assessmentItemsGetter->getScorableItems(
            $deliveryExecution->getDelivery()->getTaoIdentifier(),
            $deliveryExecution->getTenantId(),
            $deliveryExecution->getAssessmentResultPath(),
            null
        );

        $this->deliveryExecutionItemProcessor->processItems(
            $deliveryExecution->getDelivery()->getTenantId(),
            $deliveryExecution,
            $scorableItems
        );

        $this->deliveryExecutionStorer->store($deliveryExecution);
    }
}
