<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Extractor;

use App\Qti\AssessmentResult\Extractor\ScoreExtractor;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Update\Model\ItemResultUpdate;
use App\Qti\AssessmentResult\Update\Model\OutcomeVariableUpdate;
use PHPUnit\Framework\TestCase;
use qtism\common\datatypes\QtiIdentifier;
use qtism\data\results\AssessmentResult;
use qtism\data\results\ItemResult;
use qtism\data\results\ItemResultCollection;
use qtism\data\results\ItemVariableCollection;
use qtism\data\results\ResultOutcomeVariable;
use qtism\data\state\Value;
use qtism\data\state\ValueCollection;

class ScoreExtractorTest extends TestCase
{
    private ScoreExtractor $subject;

    protected function setUp(): void
    {
        $this->subject = new ScoreExtractor();
    }

    /**
     * @dataProvider itemProvider
     */
    public function testExtract(array $itemVariables, array $resultUpdateItemResults, float $expectedScore, float $expectedMaxScore): void
    {
        $itemResultMock = $this->createMock(ItemResult::class);
        $itemResultMock
            ->method('getIdentifier')
            ->willReturn(new QtiIdentifier('item-1'));
        $itemResultMock
            ->method('hasItemVariables')
            ->willReturn(0 < count($itemVariables));
        $itemResultMock
            ->method('getItemVariables')
            ->willReturn(new ItemVariableCollection($itemVariables));

        $assessmentResultMock = $this->createMock(AssessmentResult::class);
        $assessmentResultMock
            ->expects($this->once())
            ->method('getItemResults')
            ->willReturn(new ItemResultCollection([$itemResultMock]));

        $resultUpdateMock = $this->createMock(AssessmentResultUpdate::class);
        $resultUpdateMock
            ->expects($this->once())
            ->method('getItemResults')
            ->willReturn($resultUpdateItemResults);

        $extractedScore = $this->subject->extract($assessmentResultMock, $resultUpdateMock);

        $this->assertSame($expectedScore, $extractedScore->getScore());
        $this->assertSame($expectedMaxScore, $extractedScore->getMaxScore());
    }

    public function itemProvider(): array
    {
        return [
            'when there are only item variables' => [
                [
                    new ResultOutcomeVariable(new QtiIdentifier('SCORE'), 0, null, new ValueCollection([new Value(1.0)])),
                    new ResultOutcomeVariable(new QtiIdentifier('MAXSCORE'), 0, null, new ValueCollection([new Value(2.0)])),
                ],
                [],
                1.0,
                2.0,
            ],
            'when there are item and result update variables' => [
                [
                    new ResultOutcomeVariable(new QtiIdentifier('SCORE'), 0, null, new ValueCollection([new Value(1.0)])),
                    new ResultOutcomeVariable(new QtiIdentifier('MAXSCORE'), 0, null, new ValueCollection([new Value(2.0)])),
                ],
                [
                    $this->createItemResultUpdate('item-1', 2.0),
                ],
                2.0,
                2.0,
            ],
            'when there are valid and unknown result update variables' => [
                [
                    new ResultOutcomeVariable(new QtiIdentifier('SCORE'), 0, null, new ValueCollection([new Value(1.0)])),
                    new ResultOutcomeVariable(new QtiIdentifier('MAXSCORE'), 0, null, new ValueCollection([new Value(2.0)])),
                ],
                [
                    $this->createItemResultUpdate('item-2', 2.0),
                ],
                1.0,
                2.0,
            ],
        ];
    }

    private function createItemResultUpdate(string $identifier, float $score): ItemResultUpdate
    {
        $itemResultUpdate = new ItemResultUpdate($identifier, 'scorerId_1');
        $itemResultUpdate->addOutcomeVariable(
            new OutcomeVariableUpdate(
                (string)$score,
                'SCORE',
                OutcomeVariableUpdate::TYPE_STRING,
                OutcomeVariableUpdate::CARDINALITY_SINGLE
            )
        );

        return $itemResultUpdate;
    }
}
