<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\ScorableItem;
use App\Domain\Entity\ScorableItemSchedule;
use DateTimeInterface;

class ScorableItemScheduleFactory
{
    public function createScorableItemSchedule(
        ScorableItem $scorableItem,
        string $engineName,
        DateTimeInterface $schedule
    ): ScorableItemSchedule {
        return  new ScorableItemSchedule($scorableItem, $engineName, $schedule);
    }
}