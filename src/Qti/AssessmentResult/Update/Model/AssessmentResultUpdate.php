<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Model;

use DateTimeInterface;
use InvalidArgumentException;

class AssessmentResultUpdate
{
    private string $sourcedId;
    private DateTimeInterface $updatedAt;
    private ?TestResultUpdate $testResultUpdate = null;
    /** @var ItemResultUpdate[] */
    private array $itemResultUpdates = [];

    public function __construct(string $sourcedId, DateTimeInterface $updatedAt)
    {
        if (empty($sourcedId)) {
            throw new InvalidArgumentException('Source ID cannot be empty');
        }

        $this->sourcedId = $sourcedId;
        $this->updatedAt = $updatedAt;
    }

    public function getSourcedId(): string
    {
        return $this->sourcedId;
    }

    public function setTestResult(TestResultUpdate $testResultUpdate): void
    {
        $testResultUpdate->setDatestamp($this->updatedAt);
        $this->testResultUpdate = $testResultUpdate;
    }

    public function addItemResult(ItemResultUpdate $itemResultUpdate): void
    {
        $itemResultUpdate->setDatestamp($this->updatedAt);
        $this->itemResultUpdates[] = $itemResultUpdate;
    }

    public function getTestResult(): ?TestResultUpdate
    {
        return $this->testResultUpdate;
    }

    /** @return  ItemResultUpdate[] */
    public function getItemResults(): array
    {
        return $this->itemResultUpdates;
    }

    public function getScorersIds(): array
    {
        $ids = [];

        foreach ($this->itemResultUpdates as $itemResultUpdate) {

            $scorerId = $itemResultUpdate->getScorerId();

            if('' !== trim($scorerId)) {
                $ids[] = $scorerId;
            }
        }

        return array_unique($ids);
    }
}
