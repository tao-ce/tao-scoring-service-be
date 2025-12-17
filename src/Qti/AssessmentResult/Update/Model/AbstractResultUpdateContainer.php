<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Model;

use Carbon\Carbon;
use DateTimeInterface;

abstract class AbstractResultUpdateContainer
{
    /** @var string */
    private $identifier;

    /** @var DateTimeInterface */
    private $datestamp;

    /** @var OutcomeVariableUpdate[] */
    private $outcomeVariables = [];

    public function __construct(string $identifier)
    {
        $this->identifier = $identifier;
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    public function setDatestamp(DateTimeInterface $updatedAt): void
    {
        $this->datestamp = $updatedAt;
    }

    public function getDatestamp(): DateTimeInterface
    {
        return $this->datestamp ?? Carbon::now()->toDateTime();
    }

    public function addOutcomeVariable(OutcomeVariableUpdate $variable): void
    {
        $this->outcomeVariables[] = $variable;
    }

    /** @return OutcomeVariableUpdate[] */
    public function getOutcomeVariables(): array
    {
        return $this->outcomeVariables;
    }
}
