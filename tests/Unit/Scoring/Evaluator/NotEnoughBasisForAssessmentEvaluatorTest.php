<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Evaluator;

use App\Scoring\Evaluator\NotEnoughBasisForAssessmentEvaluator;
use App\Scoring\Exception\NotEnoughBasisForAssessmentException;
use App\Scoring\Model\LowestGradeAchieved;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class NotEnoughBasisForAssessmentEvaluatorTest extends TestCase
{
    private LoggerInterface|MockObject $loggerMock;
    private NotEnoughBasisForAssessmentEvaluator $subject;

    protected function setUp(): void
    {
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new NotEnoughBasisForAssessmentEvaluator(
            $this->loggerMock,
        );
    }
    
    /**
     * @dataProvider notEnoughBasisNoMatchDataProvider
     */
    public function testNoMatchingNotEnoughBasisForAssessment(array $logs, array $lowestGradeAchievedData): void
    {
        $this->loggerMock
            ->expects(self::any())
            ->method('debug')
            ->withConsecutive(...$logs)
        ;

        $result = $this->subject->evaluate($this->getLowestGradeAchievedArray($lowestGradeAchievedData));

        self::assertNull($result);
    }

    public static function notEnoughBasisNoMatchDataProvider(): array
    {
        return [
            '2_false_flags' => [
                [
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Comparing: scorer_1:scorer_2'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Evaluation criteria not met: scorer_1:scorer_2'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Evaluation unsuccessful'],
                ],
                [
                    'scorer_1' => [
                        'notEnoughBasisForAssessment' => false,
                    ],
                    'scorer_2' => [
                        'notEnoughBasisForAssessment' => false,
                    ],
                ]
            ],
            '3_false_flags' => [
                [
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Comparing: scorer_1:scorer_2'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Evaluation criteria not met: scorer_1:scorer_2'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Comparing: scorer_1:scorer_3'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Evaluation criteria not met: scorer_1:scorer_3'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Comparing: scorer_2:scorer_3'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Evaluation criteria not met: scorer_2:scorer_3'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Evaluation unsuccessful'],
                ],
                [
                    'scorer_1' => [
                        'notEnoughBasisForAssessment' => false,
                    ],
                    'scorer_2' => [
                        'notEnoughBasisForAssessment' => false,
                    ],
                    'scorer_3' => [
                        'notEnoughBasisForAssessment' => false,
                    ],
                ]
            ],
        ];
    }

    /**
     * @dataProvider notEnoughBasisMatchDataProvider
     */
    public function testMatchingNotEnoughBasisForAssessment(array $logs, array $lowestGradeAchievedData): void
    {
        $this->loggerMock
            ->expects(self::any())
            ->method('debug')
            ->withConsecutive(...$logs)
        ;

        self::expectException(NotEnoughBasisForAssessmentException::class);
        self::expectExceptionMessage(NotEnoughBasisForAssessmentException::fromIsNotEnoughBasisForAssessment()->getMessage());

        $this->subject->evaluate($this->getLowestGradeAchievedArray($lowestGradeAchievedData));

    }

    public static function notEnoughBasisMatchDataProvider(): array
    {
        return [
            '2_true_flags' => [
                [
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Comparing: scorer_1:scorer_2'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Evaluation criteria met with exception thrown: scorer_1:scorer_2'],
                ],
                [
                    'scorer_1' => [
                        'notEnoughBasisForAssessment' => true,
                    ],
                    'scorer_2' => [
                        'notEnoughBasisForAssessment' => true,
                    ],
                ]
            ],
            '3_true_flags' => [
                [
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Comparing: scorer_1:scorer_2'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Evaluation criteria met with exception thrown: scorer_1:scorer_2'],
                ],
                [
                    'scorer_1' => [
                        'notEnoughBasisForAssessment' => true,
                    ],
                    'scorer_2' => [
                        'notEnoughBasisForAssessment' => true,
                    ],
                    'scorer_3' => [
                        'notEnoughBasisForAssessment' => true,
                    ],
                ]
            ],
            '2_true_1_false_flags' => [
                [
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Comparing: scorer_1:scorer_2'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Evaluation criteria met with exception thrown: scorer_1:scorer_2'],
                ],
                [
                    'scorer_1' => [
                        'notEnoughBasisForAssessment' => true,
                    ],
                    'scorer_2' => [
                        'notEnoughBasisForAssessment' => true,
                    ],
                    'scorer_3' => [
                        'notEnoughBasisForAssessment' => false,
                    ],
                ]
            ],
            '1_false_2_true_flags' => [
                [
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Comparing: scorer_1:scorer_2'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Evaluation criteria not met: scorer_1:scorer_2'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Comparing: scorer_1:scorer_3'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Evaluation criteria not met: scorer_1:scorer_3'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Comparing: scorer_2:scorer_3'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Evaluation criteria met with exception thrown: scorer_2:scorer_3'],
                ],
                [
                    'scorer_1' => [
                        'notEnoughBasisForAssessment' => false,
                    ],
                    'scorer_2' => [
                        'notEnoughBasisForAssessment' => true,
                    ],
                    'scorer_3' => [
                        'notEnoughBasisForAssessment' => true,
                    ],
                ]
            ],
            '1_true_1_false_1_true_flags' => [
                [
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Comparing: scorer_1:scorer_2'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Evaluation criteria not met: scorer_1:scorer_2'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Comparing: scorer_1:scorer_3'],
                    ['[Evaluator: notEnoughBasisForAssessmentEvaluator] Evaluation criteria met with exception thrown: scorer_1:scorer_3'],
                ],
                [
                    'scorer_1' => [
                        'notEnoughBasisForAssessment' => true,
                    ],
                    'scorer_2' => [
                        'notEnoughBasisForAssessment' => false,
                    ],
                    'scorer_3' => [
                        'notEnoughBasisForAssessment' => true,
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
        $lowestGradeAchievedMock->method('getIsNotEnoughBasisForAssessment')
            ->willReturn($lowestGradeAchievedData['notEnoughBasisForAssessment']);

        return $lowestGradeAchievedMock;
    }
}
