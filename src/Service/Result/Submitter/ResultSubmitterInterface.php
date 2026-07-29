<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Result\Submitter;

use App\Domain\Entity\DeliveryExecution;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;

interface ResultSubmitterInterface
{
    /**
     * Returns true if particular submitter supports submission of given delivery execution result
     */
    public function canSubmit(DeliveryExecution $deliveryExecution): bool;

    /**
     * Renders results to the necessary format and submits to the necessary destination
     */
    public function submit(AssessmentResultUpdate $resultUpdate, DeliveryExecution $deliveryExecution, ?AssessmentResultUpdate $oldResultUpdate): void;
}
