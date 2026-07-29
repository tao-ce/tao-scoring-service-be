<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Qti\AssessmentResult\Update\Calculation;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Qti\AssessmentResult\Update\Calculation\AssessmentResultCalculator;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Update\Render\UpdateResultXmlRenderer;
use Carbon\Carbon;
use League\Flysystem\Filesystem;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class AssessmentResultCalculatorTest extends KernelTestCase
{
    private const DELIVERY_ID = 'deliveryId';
    private const DELIVERY_EXECUTION_FILE_PATH = 'delivery/assessment-result.xml';

    /** @var Filesystem */
    private $resultXmlStorage;

    /** @var Filesystem */
    private $testXmlStorage;

    /** @var string */
    private $resourcesDir;

    /** @var AssessmentResultCalculator */
    private $subject;

    protected function setUp(): void
    {
        static::bootKernel();

        Carbon::setTestNow('2021-01-01 00:00:00');

        $this->resultXmlStorage = static::getContainer()->get('qti_delivery_result_xmls.storage');
        $this->testXmlStorage = static::getContainer()->get('qti_compiled_packages.storage');
        $this->resourcesDir = realpath(__DIR__ . '/../../../../../Resources/qti/calculation');

        $this->subject = static::getContainer()->get(AssessmentResultCalculator::class);
    }

    /** @dataProvider resultCalculatorDataProvider */
    public function testItRecalculatesResultsProperly(
        string $testName,
        string $resultName,
        string $updateName,
        array $scores
    ): void {
        $this->prepareTestXml($testName);
        $this->prepareResultXml($resultName);

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn(self::DELIVERY_ID);

        $deliveryExecution = new DeliveryExecution(
            'delivery-execution',
            'test-taker-id',
            self::DELIVERY_EXECUTION_FILE_PATH,
            $deliveryMock
        );

        foreach ($scores as $itemId => $outcomeDeclarations) {
            $scorableItem = new ScorableItem($itemId);

            $odCollection = [];
            foreach ($outcomeDeclarations as $id => $score) {
                $odCollection[] = ['outcomeDeclarationId' => $id, 'score' => $score];
            }

            $scorableItem->setOutcomeDeclarations($odCollection);
            $deliveryExecution->addScorableItem($scorableItem);
        }

        $result = $this->subject->recalculateResults($deliveryExecution, false);

        $this->ensureResultMatchesExpectedXml($result, $testName, $updateName);
    }


    public function resultCalculatorDataProvider(): array
    {
        $testData = [];

        foreach ($this->languagesAssessmentData() as $key => $testDatum) {
            $testData["languages-${key}"] = $testDatum;
        }

        foreach ($this->nsaNov20AssessmentData() as $key => $testDatum) {
            $testData["nsa-nov20-${key}"] = $testDatum;
        }

        return $testData;
    }

    private function languagesAssessmentData(): array
    {
        $low = [
            'item-1' => ['QUALITY' => 1],
            'item-2' => ['QUALITY' => 3],
            'item-3' => ['QUALITY' => 5],
            'item-4' => ['QUALITY' => 7],
        ];

        $zeroes = [
            'item-1' => ['QUALITY' => 0],
            'item-2' => ['QUALITY' => 0],
            'item-3' => ['QUALITY' => 0],
            'item-4' => ['QUALITY' => 0],
        ];

        $high = [
            'item-1' => ['QUALITY' => 7],
            'item-2' => ['QUALITY' => 3],
            'item-3' => ['QUALITY' => 5],
            'item-4' => ['QUALITY' => 7],
        ];

        return [
            'no-proc-zeroes' => ['languages', 'languages', 'zeroes', $zeroes],
            'no-proc-low' => ['languages','languages', 'low', $low],
            'no-proc-high' => ['languages', 'languages', 'high', $high],
            'cut-zeroes' => ['languages-cut', 'languages-cut', 'zeroes', $zeroes],
            'cut-low' => ['languages-cut', 'languages-cut', 'low', $low],
            'cut-high' => ['languages-cut', 'languages-cut', 'high', $high],
            'cut-all-zeroes' => ['languages-cut-all', 'languages-cut-all', 'zeroes', $zeroes],
            'cut-all-low' => ['languages-cut-all', 'languages-cut-all', 'low', $low],
            'cut-all-high' => ['languages-cut-all', 'languages-cut-all', 'high', $high],
            'cut-categories-zeroes' => ['languages-cut-categories', 'languages-cut-categories', 'zeroes', $zeroes],
            'cut-categories-low' => ['languages-cut-categories', 'languages-cut-categories', 'low', $low],
            'cut-categories-high' => ['languages-cut-categories', 'languages-cut-categories', 'high', $high],
            'cut-weight-zeroes' => ['languages-cut-weight', 'languages-cut-weight', 'zeroes', $zeroes],
            'cut-weight-low' => ['languages-cut-weight', 'languages-cut-weight', 'low', $low],
            'cut-weight-high' => ['languages-cut-weight', 'languages-cut-weight', 'high', $high],
            'total-zeroes' => ['languages-total', 'languages-total', 'zeroes', $zeroes],
            'total-low' => ['languages-total', 'languages-total', 'low', $low],
            'total-high' => ['languages-total', 'languages-total', 'high', $high],
            'total-all-zeroes' => ['languages-total-all', 'languages-total-all', 'zeroes', $zeroes],
            'total-all-low' => ['languages-total-all', 'languages-total-all', 'low', $low],
            'total-all-high' => ['languages-total-all', 'languages-total-all', 'high', $high],
            'total-categories-zeroes' => ['languages-total-categories', 'languages-total-categories', 'zeroes', $zeroes],
            'total-categories-low' => ['languages-total-categories', 'languages-total-categories', 'low', $low],
            'total-categories-high' => ['languages-total-categories', 'languages-total-categories', 'high', $high],
            'total-weight-zeroes' => ['languages-total-weight', 'languages-total-weight', 'zeroes', $zeroes],
            'total-weight-low' => ['languages-total-weight', 'languages-total-weight', 'low', $low],
            'total-weight-high' => ['languages-total-weight', 'languages-total-weight', 'high', $high],
            'without-sourced-id' => ['languages-without-sourced-id','languages-without-sourced-id', 'low', $low],
        ];
    }

    private function nsaNov20AssessmentData(): array
    {
        $lkl1Zeroes = [
            'item-12' => ['MANUAL_SCORE' => 0],
            'item-14' => ['MANUAL_SCORE' => 0],
            'item-19' => ['MANUAL_SCORE_1' => 0, 'MANUAL_SCORE_2' => 0, 'MANUAL_SCORE_3' => 0, 'MANUAL_SCORE_4' => 0],
            'item-20' => ['MANUAL_SCORE_1' => 0, 'MANUAL_SCORE_2' => 0, 'MANUAL_SCORE_3' => 0, 'MANUAL_SCORE_4' => 0],
            'item-21' => ['MANUAL_SCORE_1' => 0, 'MANUAL_SCORE_2' => 0, 'MANUAL_SCORE_3' => 0, 'MANUAL_SCORE_4' => 0]
        ];

        $lkl1Max = [
            'item-12' => ['MANUAL_SCORE' => 2],
            'item-14' => ['MANUAL_SCORE' => 2],
            'item-19' => ['MANUAL_SCORE_1' => 1, 'MANUAL_SCORE_2' => 3, 'MANUAL_SCORE_3' => 2, 'MANUAL_SCORE_4' => 1],
            'item-20' => ['MANUAL_SCORE_1' => 1, 'MANUAL_SCORE_2' => 3, 'MANUAL_SCORE_3' => 2, 'MANUAL_SCORE_4' => 1],
            'item-21' => ['MANUAL_SCORE_1' => 1, 'MANUAL_SCORE_2' => 3, 'MANUAL_SCORE_3' => 2, 'MANUAL_SCORE_4' => 1]
        ];

        $lkl2Zeroes = [
            'item-12' => ['MANUAL_SCORE' => 0],
            'item-17' => ['MANUAL_SCORE' => 0],
            'item-19' => ['MANUAL_SCORE_1' => 0, 'MANUAL_SCORE_2' => 0, 'MANUAL_SCORE_3' => 0, 'MANUAL_SCORE_4' => 0],
            'item-20' => ['MANUAL_SCORE_1' => 0, 'MANUAL_SCORE_2' => 0, 'MANUAL_SCORE_3' => 0, 'MANUAL_SCORE_4' => 0],
            'item-21' => ['MANUAL_SCORE_1' => 0, 'MANUAL_SCORE_2' => 0, 'MANUAL_SCORE_3' => 0, 'MANUAL_SCORE_4' => 0]
        ];

        $lkl2Max = [
            'item-12' => ['MANUAL_SCORE' => 1],
            'item-17' => ['MANUAL_SCORE' => 4],
            'item-19' => ['MANUAL_SCORE_1' => 1, 'MANUAL_SCORE_2' => 3, 'MANUAL_SCORE_3' => 2, 'MANUAL_SCORE_4' => 1],
            'item-20' => ['MANUAL_SCORE_1' => 1, 'MANUAL_SCORE_2' => 3, 'MANUAL_SCORE_3' => 2, 'MANUAL_SCORE_4' => 1],
            'item-21' => ['MANUAL_SCORE_1' => 1, 'MANUAL_SCORE_2' => 3, 'MANUAL_SCORE_3' => 2, 'MANUAL_SCORE_4' => 1]
        ];

        return [
            'lkl1-zeroes' => ['nsa-nov20-lkl1', 'nsa-nov20-lkl1', 'zeroes', $lkl1Zeroes],
            'lkl1-max' => ['nsa-nov20-lkl1', 'nsa-nov20-lkl1', 'max', $lkl1Max],
            'lkl2-zeroes' => ['nsa-nov20-lkl2', 'nsa-nov20-lkl2', 'zeroes', $lkl2Zeroes],
            'lkl2-max' => ['nsa-nov20-lkl2', 'nsa-nov20-lkl2', 'max', $lkl2Max]
        ];
    }


    private function prepareTestXml(string $testName): void
    {
        $testXml = file_get_contents(sprintf('%s/test/%s.xml', $this->resourcesDir, $testName));
        $targetPath = sprintf('%s/compact-test.xml', self::DELIVERY_ID);
        $this->copyFileContentsIntoStorage($testXml, $targetPath, $this->testXmlStorage);
    }

    private function prepareResultXml(string $resultName): void
    {
        $testXml = file_get_contents(sprintf('%s/result/%s.xml', $this->resourcesDir, $resultName));
        $this->copyFileContentsIntoStorage($testXml, self::DELIVERY_EXECUTION_FILE_PATH, $this->resultXmlStorage);
    }

    private function copyFileContentsIntoStorage(string $fileContent, string $targetPath, Filesystem $storage): void
    {
        $storage->write($targetPath, $fileContent);
    }

    private function ensureResultMatchesExpectedXml(
        AssessmentResultUpdate $result,
        string $testName,
        string $updateName
    ): void {
        $expectedXml = file_get_contents(
            sprintf('%s/expected/%s/%s.xml', $this->resourcesDir, $testName, $updateName)
        );

        $actualXml = static::getContainer()->get(UpdateResultXmlRenderer::class)->render($result);

        self::assertSame($this->normalizeXml($expectedXml), $this->normalizeXml($actualXml));
    }

    private function normalizeXml(string $xml): string
    {
        return preg_replace('/>\s+</m', '><', $xml);
    }
}
