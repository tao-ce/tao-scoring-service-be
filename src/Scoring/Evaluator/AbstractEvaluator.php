<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Evaluator;

use App\Scoring\Evaluator\Interface\EvaluatorInterface;
use App\Scoring\Exception\Interface\EvaluatorExceptionInterface;
use App\Scoring\Exception\NotEnoughBasisForAssessmentException;
use Psr\Log\LoggerInterface;

abstract class AbstractEvaluator implements EvaluatorInterface
{
    public function __construct(
        protected readonly LoggerInterface $logger,
    ) { }

    /**
     * @throws NotEnoughBasisForAssessmentException
     */
    public function evaluate(array $elementsToEvaluate): ?array
    {
        $ids = array_keys($elementsToEvaluate);
        $idsCnt = count($ids);

        for ($i = 0; $i < $idsCnt-1; $i++) {
            $compare = $elementsToEvaluate[$ids[$i]];

            for ($j = $i + 1; $j < $idsCnt; $j++) {
                $compareTo = $elementsToEvaluate[$ids[$j]];

                $this->logger->debug(
                    sprintf(
                        '[Evaluator: %s] Comparing: %s:%s',
                        $this->getEvaluatorName(),
                        $ids[$i],
                        $ids[$j]
                    )
                );

                try {
                    $result = $this->evaluateElements($compare, $compareTo);
                } catch (EvaluatorExceptionInterface $e) {

                    $this->logger->debug(
                        sprintf(
                            '[Evaluator: %s] Evaluation criteria met with exception thrown: %s:%s',
                            $this->getEvaluatorName(),
                            $ids[$i],
                            $ids[$j]
                        )
                    );

                    throw $e;
                }

                if ($result) {
                    $this->logger->debug(
                        sprintf(
                            '[Evaluator: %s] Evaluation criteria met: %s:%s',
                            $this->getEvaluatorName(),
                            $ids[$i],
                            $ids[$j]
                        )
                    );

                    return [$compare, $compareTo];
                }

                $this->logger->debug(
                    sprintf(
                        '[Evaluator: %s] Evaluation criteria not met: %s:%s',
                        $this->getEvaluatorName(),
                        $ids[$i],
                        $ids[$j]
                    )
                );

            }
        }

        $this->logger->debug(
            sprintf(
                '[Evaluator: %s] Evaluation unsuccessful',
                $this->getEvaluatorName()
            )
        );

        return null;
    }

    abstract protected function getEvaluatorName(): string;
}