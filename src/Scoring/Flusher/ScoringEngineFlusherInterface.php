<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Scoring\Flusher;

use App\Gateway\Exception\ScoringEngineGatewayException;
use App\Scoring\Exception\ScoringEngineRecoverableException;
use App\Scoring\Model\ScorableDeliveryCollection;
use App\Scoring\Model\ScorableDeliveryExecutionCollection;

interface ScoringEngineFlusherInterface
{
    /**
     * @throws ScoringEngineRecoverableException
     * @throws ScoringEngineGatewayException
     */
    public function flushDelivery(ScorableDeliveryCollection $scorableDeliveryCollection): void;

    /**
     * @throws ScoringEngineRecoverableException
     * @throws ScoringEngineGatewayException
     */
    public function flushResponses(ScorableDeliveryExecutionCollection $scorableDeliveryExecutionCollection): void;
}
