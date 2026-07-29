<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableElementSchedule;
use App\Domain\Entity\ScorableTest;
use DateTimeInterface;
class ScorableElementScheduleFactory
{
    public function createScorableItemSchedule(
        ScorableItem $scorableItem,
        string $engineName,
        DateTimeInterface $schedule
    ): ScorableElementSchedule {
        $schedule = new ScorableElementSchedule($engineName, $schedule);
        $schedule->setScorableItem($scorableItem);

        return $schedule;
    }

    public function createScorableTestSchedule(
        ScorableTest $scorableTest,
        string $engineName,
        DateTimeInterface $schedule
    ): ScorableElementSchedule {
        $schedule = new ScorableElementSchedule($engineName, $schedule);
        $schedule->setScorableTest($scorableTest);

        return $schedule;
    }
}
