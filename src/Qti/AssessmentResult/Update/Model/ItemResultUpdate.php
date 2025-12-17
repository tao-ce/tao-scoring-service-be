<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Model;

class ItemResultUpdate extends AbstractResultUpdateContainer
{
    private const SESSION_STATUS_FINAL = 'final';
    private const DEFAULT_VARIABLE_SCORE_STATUS_ID = 'scoreStatus';
    private const DEFAULT_VARIABLE_SCORE_STATUS_VALUE = 'scored';

    private string $sessionStatus;
    private string $scorerId;

    public function __construct(string $identifier,?string $scorerId)
    {
        $this->sessionStatus = self::SESSION_STATUS_FINAL;
        $this->scorerId = $scorerId ?? '';

        // each item result should have default variable
        $this->addOutcomeVariable(
            new OutcomeVariableUpdate(
                self::DEFAULT_VARIABLE_SCORE_STATUS_VALUE,
                self::DEFAULT_VARIABLE_SCORE_STATUS_ID,
                OutcomeVariableUpdate::TYPE_STRING
            )
        );

        parent::__construct($identifier);
    }

    public function getSessionStatus(): string
    {
        return $this->sessionStatus;
    }

    public function getScorerId(): string
    {
        return $this->scorerId;
    }
}
