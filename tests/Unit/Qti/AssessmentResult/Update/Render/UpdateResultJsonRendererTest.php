<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Render;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Update\Model\ItemResultUpdate;
use App\Qti\AssessmentResult\Update\Model\TestResultUpdate;
use App\Qti\AssessmentResult\Update\Render\UpdateResultJsonRenderer;
use Carbon\Carbon;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class UpdateResultJsonRendererTest extends TestCase
{
    /** @var DeliveryExecution|MockObject */
    private $deliveryExecutionMock;

    /** @var UpdateResultJsonRenderer */
    private $subject;

    protected function setUp(): void
    {
        $this->deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $this->deliveryExecutionMock->method('getTaoIdentifier')->willReturn('dx-tao-identifier');
        $this->deliveryExecutionMock->method('getTaoTestTakerIdentifier')->willReturn('tt-identifier');

        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('delivery-tao-identifier');
        $this->deliveryExecutionMock->method('getDelivery')->willReturn($deliveryMock);

        $this->subject = new UpdateResultJsonRenderer();
    }

    /**
     * @dataProvider renderJsonDataProvider
     */
    public function testItRendersUpdateJsonProperly(
        AssessmentResultUpdate $assessmentResultUpdate,
        string $expectedJson
    ): void {
        self::assertSame($expectedJson, $this->subject->render($assessmentResultUpdate, $this->deliveryExecutionMock));
    }

    public function renderJsonDataProvider(): array
    {
        $datestamp = Carbon::create(2020, 12, 12, 3, 4, 5);

        $emptyResultUpdate = new AssessmentResultUpdate('source-1', $datestamp);
        $emptyResultJson = '{"assessmentResult":{"contextSourcedId":"dx-tao-identifier","userId":"tt-identifier","deliveryId":"delivery-tao-identifier","scorersIds":[],"testResult":[],"itemResult":[]}}';

        $withTestResultUpdate = new AssessmentResultUpdate('source-2', $datestamp);
        $withTestResultUpdate->setTestResult(new TestResultUpdate('test-1'));
        $withTestResultUpdateJson = '{"assessmentResult":{"contextSourcedId":"dx-tao-identifier","userId":"tt-identifier","deliveryId":"delivery-tao-identifier","scorersIds":[],"testResult":{"datestamp":"2020-12-12T03:04:05.000000","identifier":"test-1","outcomeVariable":[]},"itemResult":[]}}';

        $withItemResultUpdate = new AssessmentResultUpdate('source-3', $datestamp);
        $withItemResultUpdate->addItemResult(new ItemResultUpdate('item-1', 'scorerId_1'));
        $withItemResultUpdateJson = '{"assessmentResult":{"contextSourcedId":"dx-tao-identifier","userId":"tt-identifier","deliveryId":"delivery-tao-identifier","scorersIds":["scorerId_1"],"testResult":[],"itemResult":[{"datestamp":"2020-12-12T03:04:05.000000","identifier":"item-1","sessionStatus":"final","scorerId":"scorerId_1","outcomeVariable":[{"baseType":"string","cardinality":"single","identifier":"scoreStatus","value":"scored"}]}]}}';

        $withAllResultsUpdate = new AssessmentResultUpdate('source-3', $datestamp);
        $withAllResultsUpdate->setTestResult(new TestResultUpdate('test-1'));
        $withAllResultsUpdate->addItemResult(new ItemResultUpdate('item-1', 'scorerId_1'));
        $withAllResultsUpdateJson = '{"assessmentResult":{"contextSourcedId":"dx-tao-identifier","userId":"tt-identifier","deliveryId":"delivery-tao-identifier","scorersIds":["scorerId_1"],"testResult":{"datestamp":"2020-12-12T03:04:05.000000","identifier":"test-1","outcomeVariable":[]},"itemResult":[{"datestamp":"2020-12-12T03:04:05.000000","identifier":"item-1","sessionStatus":"final","scorerId":"scorerId_1","outcomeVariable":[{"baseType":"string","cardinality":"single","identifier":"scoreStatus","value":"scored"}]}]}}';

        $withItemResultUpdateNullScorer = new AssessmentResultUpdate('source-3', $datestamp);
        $withItemResultUpdateNullScorer->addItemResult(new ItemResultUpdate('item-1', null));
        $withItemResultUpdateNullScorerJson = '{"assessmentResult":{"contextSourcedId":"dx-tao-identifier","userId":"tt-identifier","deliveryId":"delivery-tao-identifier","scorersIds":[],"testResult":[],"itemResult":[{"datestamp":"2020-12-12T03:04:05.000000","identifier":"item-1","sessionStatus":"final","scorerId":"","outcomeVariable":[{"baseType":"string","cardinality":"single","identifier":"scoreStatus","value":"scored"}]}]}}';

        $withItemResultUpdateEmptyScorer = new AssessmentResultUpdate('source-3', $datestamp);
        $withItemResultUpdateEmptyScorer->addItemResult(new ItemResultUpdate('item-1', ''));
        $withItemResultUpdateEmptyScorerJson = '{"assessmentResult":{"contextSourcedId":"dx-tao-identifier","userId":"tt-identifier","deliveryId":"delivery-tao-identifier","scorersIds":[],"testResult":[],"itemResult":[{"datestamp":"2020-12-12T03:04:05.000000","identifier":"item-1","sessionStatus":"final","scorerId":"","outcomeVariable":[{"baseType":"string","cardinality":"single","identifier":"scoreStatus","value":"scored"}]}]}}';


        return [
            'empty-result'                  => [$emptyResultUpdate, $emptyResultJson],
            'with-test-result'              => [$withTestResultUpdate, $withTestResultUpdateJson],
            'with-item-result'              => [$withItemResultUpdate, $withItemResultUpdateJson],
            'with-all-results'              => [$withAllResultsUpdate, $withAllResultsUpdateJson],
            'with-item-result-null-scorer'  => [$withItemResultUpdateNullScorer, $withItemResultUpdateNullScorerJson],
            'with-item-result-empty-scorer' => [$withItemResultUpdateEmptyScorer, $withItemResultUpdateEmptyScorerJson],
        ];
    }
}
