<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Render;

use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Update\Model\ItemResultUpdate;
use App\Qti\AssessmentResult\Update\Model\TestResultUpdate;
use App\Qti\AssessmentResult\Update\Render\UpdateResultXmlRenderer;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class UpdateResultXmlRendererTest extends TestCase
{
    /** @var UpdateResultXmlRenderer */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new UpdateResultXmlRenderer();
    }

    /**
     * @dataProvider renderXmlDataProvider
     */
    public function testItRendersUpdateXmlProperly(
        AssessmentResultUpdate $assessmentResultUpdate,
        string $expectedXml
    ): void {
        self::assertSame($expectedXml, $this->normalizeXml($this->subject->render($assessmentResultUpdate)));
    }

    public function renderXmlDataProvider(): array
    {
        $datestamp = Carbon::create(2020, 12, 12, 3, 4, 5);

        $emptyResultUpdate = new AssessmentResultUpdate('source-1', $datestamp);
        $emptyResultXml = '<?xml version="1.0" encoding="utf-8"?><assessmentResult xmlns="http://www.imsglobal.org/xsd/imsqti_result_v2p1"><context sourcedId="source-1"/></assessmentResult>';

        $withTestResultUpdate = new AssessmentResultUpdate('source-2', $datestamp);
        $withTestResultUpdate->setTestResult(new TestResultUpdate('test-1'));
        $withTestResultXml = '<?xml version="1.0" encoding="utf-8"?><assessmentResult xmlns="http://www.imsglobal.org/xsd/imsqti_result_v2p1"><context sourcedId="source-2"/><testResult identifier="test-1" datestamp="2020-12-12T03:04:05.000000"/></assessmentResult>';

        $withItemResultUpdate = new AssessmentResultUpdate('source-3', $datestamp);
        $withItemResultUpdate->addItemResult(new ItemResultUpdate('item-1', 'scorerId_1'));
        $withItemResultXml = '<?xml version="1.0" encoding="utf-8"?><assessmentResult xmlns="http://www.imsglobal.org/xsd/imsqti_result_v2p1"><context sourcedId="source-3"/><itemResult identifier="item-1" datestamp="2020-12-12T03:04:05.000000" sessionStatus="final"><outcomeVariable identifier="scoreStatus" cardinality="single" baseType="string"><value><![CDATA[scored]]></value></outcomeVariable></itemResult></assessmentResult>';

        $withItemResultUpdateEmptyScorer = new AssessmentResultUpdate('source-3', $datestamp);
        $withItemResultUpdateEmptyScorer->addItemResult(new ItemResultUpdate('item-1', null));
        $withItemResultEmptyScorerXml = '<?xml version="1.0" encoding="utf-8"?><assessmentResult xmlns="http://www.imsglobal.org/xsd/imsqti_result_v2p1"><context sourcedId="source-3"/><itemResult identifier="item-1" datestamp="2020-12-12T03:04:05.000000" sessionStatus="final"><outcomeVariable identifier="scoreStatus" cardinality="single" baseType="string"><value><![CDATA[scored]]></value></outcomeVariable></itemResult></assessmentResult>';


        return [
            'empty-result' => [$emptyResultUpdate, $emptyResultXml],
            'with-test-result' => [$withTestResultUpdate, $withTestResultXml],
            'with-item-result' => [$withItemResultUpdate, $withItemResultXml],
            'with-item-result-empty-scorer' => [$withItemResultUpdateEmptyScorer, $withItemResultEmptyScorerXml],
        ];
    }

    private function normalizeXml(string $xml): string
    {
        return trim(preg_replace('/>\s+</m', '><', $xml));
    }
}
