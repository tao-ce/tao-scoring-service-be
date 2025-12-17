<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Evaluator;

use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableItemSubmission;
use App\Scoring\Evaluator\ScoresEvaluator;
use App\Scoring\Exception\ScoresEvaluatorException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ScoresEvaluatorTest extends TestCase
{
    private LoggerInterface|MockObject $loggerMock;
    private ScoresEvaluator $subject;

    protected function setUp(): void
    {
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new ScoresEvaluator(
            $this->loggerMock,
        );
    }

    /**
     * @dataProvider similarScoresDataProvider
     */
    public function testSimilarScores(array $logs, array $submissionsData): void
    {
        $groupedScorableItemSubmissions = $this->setUpSubmissions($submissionsData);

        $this->loggerMock
            ->expects(self::any())
            ->method('debug')
            ->withConsecutive(...$logs)
        ;

        $this->subject->getMatchingScores($groupedScorableItemSubmissions);

        self::expectNotToPerformAssertions();
    }

    public static function similarScoresDataProvider(): array
    {
        return [
            '2_similar_scores' => [
                [
                    ['Comparing scores of Scorers: scorer_1:scorer_2'],
                    ['Matching scores found: scorer_1:scorer_2']
                ],
                [
                    'scorer_1' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
                        ]
                    ],
                    'scorer_2' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
                        ]
                    ],
                ]
            ],
            '3_similar_scores' => [
                [
                    ['Comparing scores of Scorers: scorer_1:scorer_2'],
                    ['Matching scores found: scorer_1:scorer_2']
                ],
                [
                    'scorer_1' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
                        ]
                    ],
                    'scorer_2' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
                        ]
                    ],
                    'scorer_3' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
                        ]
                    ],
                ]
            ],
            '3_scores_2_similar' => [
                [
                    ['Comparing scores of Scorers: scorer_1:scorer_2'],
                    ['ScorableItemsSubmissions OutcomeDeclarations are not identical'],
                    ['Comparing scores of Scorers: scorer_1:scorer_3'],
                    ['ScorableItemsSubmissions OutcomeDeclarations are not identical'],
                    ['Comparing scores of Scorers: scorer_2:scorer_3'],
                    ['Matching scores found: scorer_2:scorer_3']
                ],
                [
                    'scorer_1' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 1],
                        ]
                    ],
                    'scorer_2' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
                        ]
                    ],
                    'scorer_3' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
                        ]
                    ],
                ]
            ],
        ];
    }

    /**
     * @dataProvider differentScoresDataProvider
     */
    public function testDifferentScores(array $logs, string $exception, array $submissionsData): void
    {
        $groupedScorableItemSubmissions = $this->setUpSubmissions($submissionsData);

        $this->loggerMock
            ->expects(self::any())
            ->method('debug')
            ->withConsecutive(...$logs)
        ;

        self::expectException(ScoresEvaluatorException::class);
        self::expectExceptionMessage($exception);

        $this->subject->getMatchingScores($groupedScorableItemSubmissions);
    }

    public static function differentScoresDataProvider(): array
    {
        return [
            '2_different_scores' => [
                [
                    ['Comparing scores of Scorers: scorer_1:scorer_2'],
                    ['ScorableItemsSubmissions OutcomeDeclarations are not identical']
                ],
                'No matching scores found for scorers: [scorer_1,scorer_2]',
                [
                    'scorer_1' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 1],
                        ]
                    ],
                    'scorer_2' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
                        ]
                    ],
                ]
            ],
            '3_different_scores' => [
                [
                    ['Comparing scores of Scorers: scorer_1:scorer_2'],
                    ['ScorableItemsSubmissions OutcomeDeclarations are not identical'],
                    ['Comparing scores of Scorers: scorer_1:scorer_3'],
                    ['ScorableItemsSubmissions OutcomeDeclarations are not identical'],
                    ['Comparing scores of Scorers: scorer_2:scorer_3'],
                    ['ScorableItemsSubmissions OutcomeDeclarations are not identical'],
                ],
                'No matching scores found for scorers: [scorer_1,scorer_2,scorer_3]',
                [
                    'scorer_1' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 1],
                        ]
                    ],
                    'scorer_2' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 2],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
                        ]
                    ],
                    'scorer_3' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 3],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 3],
                        ]
                    ],
                ]
            ],
            '2_scores_wrong_submission_cnt' => [
                [
                    ['Comparing scores of Scorers: scorer_1:scorer_2'],
                    ['ScorableItemsSubmissions count is invalid: 2:1']
                ],
                'No matching scores found for scorers: [scorer_1,scorer_2]',
                [
                    'scorer_1' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 1],
                        ],
                        2 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 1],
                        ]
                    ],
                    'scorer_2' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
                        ]
                    ],
                ]
            ],
            '2_scores_wrong_item_ids' => [
                [
                    ['Comparing scores of Scorers: scorer_1:scorer_2'],
                    ['ScorableItemsIds are not identical']
                ],
                'No matching scores found for scorers: [scorer_1,scorer_2]',
                [
                    'scorer_1' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 1],
                        ]
                    ],
                    'scorer_2' => [
                        2 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
                        ]
                    ],
                ]
            ],
            '2_scores_wrong_outcome_declarations' => [
                [
                    ['Comparing scores of Scorers: scorer_1:scorer_2'],
                    ['ScorableItemsSubmissions OutcomeDeclarations are not identical']
                ],
                'No matching scores found for scorers: [scorer_1,scorer_2]',
                [
                    'scorer_1' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_3', 'score' => 1],
                        ]
                    ],
                    'scorer_2' => [
                        1 => [
                            ['outcomeDeclarationId' => 'OUTCOME_1', 'score' => 1],
                            ['outcomeDeclarationId' => 'OUTCOME_2', 'score' => 2],
                        ]
                    ],
                ]
            ],
        ];
    }

    private function setUpSubmissions(array $submissionsData): array
    {
        $groupedScorableItemSubmissions = [];

        foreach ($submissionsData as $scorerId => $scorerSubmissionsData) {
              if (!isset($groupedScorableItemSubmissions[$scorerId])) {
                  $groupedScorableItemSubmissions[$scorerId] = [];
              }

              foreach ($scorerSubmissionsData as $itemId => $outcomeDeclarations) {
                  $groupedScorableItemSubmissions[$scorerId][] =
                      $this->createSubmissionMock($scorerId, $itemId, $outcomeDeclarations);
              }
        }

        return $groupedScorableItemSubmissions;
    }

    private function createSubmissionMock(string $scorerId, int $itemId, array $outcomeDeclarations): ScorableItemSubmission|MockObject
    {
        $scorableItemMock = $this->createMock(ScorableItem::class);
        $scorableItemMock->method('getId')->willReturn($itemId);

        $scorableItemSubmissionMock = $this->createMock(ScorableItemSubmission::class);
        $scorableItemSubmissionMock->method('getScorerId')->willReturn($scorerId);
        $scorableItemSubmissionMock->method('getOutcomeDeclarations')->willReturn($outcomeDeclarations);
        $scorableItemSubmissionMock->method('getScorableItem')->willReturn($scorableItemMock);

        return $scorableItemSubmissionMock;
    }
}