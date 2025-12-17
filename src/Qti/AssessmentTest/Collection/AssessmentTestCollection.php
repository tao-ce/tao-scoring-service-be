<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Collection;

use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Exception\AssessmentTestCollectionException;
use Countable;

class AssessmentTestCollection implements Countable
{

    public const KEY_DEFAULT_TEST = 'default';

    /** @var AssessmentTestInterface[] */
    private array $tests = [];

    public function addDefaultTest(AssessmentTestInterface $test): void
    {
        $this->tests[self::KEY_DEFAULT_TEST] = $test;
    }

    /**
     * @throws AssessmentTestCollectionException
     */
    public function getDefaultTest(): AssessmentTestInterface
    {
        if (!isset($this->tests[self::KEY_DEFAULT_TEST])) {
            throw AssessmentTestCollectionException::fromMissingDefaultTest();
        }

        return $this->tests[self::KEY_DEFAULT_TEST];
    }

    public function addTest(AssessmentTestInterface $test, string $locale): void
    {
        $this->tests[$locale] = $test;
    }

    /**
     * @return AssessmentTestInterface[]
     */
    public function getTests(): array
    {
        return $this->tests;
    }

    public function count(): int
    {
        return count($this->tests);
    }
}
