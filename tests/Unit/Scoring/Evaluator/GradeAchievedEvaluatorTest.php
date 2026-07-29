<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Evaluator;

use App\Scoring\Evaluator\GradeAchievedEvaluator;
use App\Scoring\Model\LowestGradeAchieved;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class GradeAchievedEvaluatorTest extends TestCase
{
    private LoggerInterface|MockObject $loggerMock;
    private GradeAchievedEvaluator $subject;

    protected function setUp(): void
    {
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new GradeAchievedEvaluator(
            $this->loggerMock,
        );
    }
    
    /**
     * @dataProvider scoresDataProvider
     */
    public function testScoresLowest(bool $match, array $logs, array $lowestGradeAchievedData): void
    {
        $this->loggerMock
            ->expects(self::any())
            ->method('debug')
            ->withConsecutive(...$logs)
        ;

        /** @var LowestGradeAchieved[]|null $result */
        $result = $this->subject->evaluate($this->getLowestGradeAchievedArray($lowestGradeAchievedData));

        if ($match) {
            [$compare, $compareTo] = $result;

            self::assertNotNull($result);
            self::assertSame($compare->getGradeAchieved(), $compareTo->getGradeAchieved());

        } else {
            self::assertNull($result);
        }
    }

    public static function scoresDataProvider(): array
    {
        return [
            '2_similar_scores' => [
                true, // Match or not
                [
                    ['[Evaluator: gradeAchievedEvaluator] Comparing: scorer_1:scorer_2'],
                    ['[Evaluator: gradeAchievedEvaluator] Evaluation criteria met: scorer_1:scorer_2']
                ],
                [
                    'scorer_1' => [
                        'lowestGradeAchieved' => 1,
                    ],
                    'scorer_2' => [
                        'lowestGradeAchieved' => 1,
                    ],
                ]
            ],
            '3_similar_scores' => [
                true, // Match or not
                [
                    ['[Evaluator: gradeAchievedEvaluator] Comparing: scorer_1:scorer_2'],
                    ['[Evaluator: gradeAchievedEvaluator] Evaluation criteria met: scorer_1:scorer_2']
                ],
                [
                    'scorer_1' => [
                        'lowestGradeAchieved' => 1,
                    ],
                    'scorer_2' => [
                        'lowestGradeAchieved' => 1,
                    ],
                    'scorer_3' => [
                        'lowestGradeAchieved' => 1,
                    ],
                ]
            ],
            '3_scores_2_similar' => [
                true, // Match or not
                [
                    ['[Evaluator: gradeAchievedEvaluator] Comparing: scorer_1:scorer_2'],
                    ['[Evaluator: gradeAchievedEvaluator] Evaluation criteria not met: scorer_1:scorer_2'],
                    ['[Evaluator: gradeAchievedEvaluator] Comparing: scorer_1:scorer_3'],
                    ['[Evaluator: gradeAchievedEvaluator] Evaluation criteria not met: scorer_1:scorer_3'],
                    ['[Evaluator: gradeAchievedEvaluator] Comparing: scorer_2:scorer_3'],
                    ['[Evaluator: gradeAchievedEvaluator] Evaluation criteria met: scorer_2:scorer_3']
                ],
                [
                    'scorer_1' => [
                        'lowestGradeAchieved' => 2,
                    ],
                    'scorer_2' => [
                        'lowestGradeAchieved' => 1,
                    ],
                    'scorer_3' => [
                        'lowestGradeAchieved' => 1,
                    ],
                ]
            ],
            '2_different_scores' => [
                false, // Match or not
                [
                    ['[Evaluator: gradeAchievedEvaluator] Comparing: scorer_1:scorer_2'],
                    ['[Evaluator: gradeAchievedEvaluator] Evaluation criteria not met: scorer_1:scorer_2'],
                    ['[Evaluator: gradeAchievedEvaluator] Evaluation unsuccessful']
                ],
                [
                    'scorer_1' => [
                        'lowestGradeAchieved' => 1,
                    ],
                    'scorer_2' => [
                        'lowestGradeAchieved' => 2,
                    ],
                ]
            ],
            '3_different_scores' => [
                false, // Match or not
                [
                    ['[Evaluator: gradeAchievedEvaluator] Comparing: scorer_1:scorer_2'],
                    ['[Evaluator: gradeAchievedEvaluator] Evaluation criteria not met: scorer_1:scorer_2'],
                    ['[Evaluator: gradeAchievedEvaluator] Comparing: scorer_1:scorer_3'],
                    ['[Evaluator: gradeAchievedEvaluator] Evaluation criteria not met: scorer_1:scorer_3'],
                    ['[Evaluator: gradeAchievedEvaluator] Comparing: scorer_2:scorer_3'],
                    ['[Evaluator: gradeAchievedEvaluator] Evaluation criteria not met: scorer_2:scorer_3'],
                    ['[Evaluator: gradeAchievedEvaluator] Evaluation unsuccessful']
                ],
                [
                    'scorer_1' => [
                        'lowestGradeAchieved' => 1,
                    ],
                    'scorer_2' => [
                        'lowestGradeAchieved' => 2,
                    ],
                    'scorer_3' => [
                        'lowestGradeAchieved' => 3,
                    ],
                ]
            ],
        ];
    }


    private function getLowestGradeAchievedArray(array $lowestGradeAchievedScorersData): array
    {
        $lowestGradeAchievedArray = [];

        foreach ($lowestGradeAchievedScorersData as $scorerId => $data) {
            $lowestGradeAchievedArray[$scorerId] = $this->createLowestGradeAchievedMock($data);
        }

        return $lowestGradeAchievedArray;
    }

    private function createLowestGradeAchievedMock(array $lowestGradeAchievedData): LowestGradeAchieved|MockObject
    {
        $lowestGradeAchievedMock = $this->createMock(LowestGradeAchieved::class);
        $lowestGradeAchievedMock->method('getGradeAchieved')->willReturn($lowestGradeAchievedData['lowestGradeAchieved']);

        return $lowestGradeAchievedMock;
    }
}
