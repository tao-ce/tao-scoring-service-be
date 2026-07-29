<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

class ScorableTest extends AbstractScorableElement
{
    private string $testIdentifier;

    public function __construct(string $testIdentifier)
    {
        $this->testIdentifier = $testIdentifier;

        parent::__construct();
    }

    public function getTestIdentifier(): string
    {
        return $this->testIdentifier;
    }

    public function addScorableElementSchedule(ScorableElementSchedule $scorableElementSchedule): self
    {
        $this->scorableElementSchedules->add($scorableElementSchedule);
        $scorableElementSchedule->setScorableTest($this);

        return $this;
    }
}