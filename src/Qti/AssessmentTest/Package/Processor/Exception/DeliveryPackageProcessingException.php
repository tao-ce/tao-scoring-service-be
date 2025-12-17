<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Package\Processor\Exception;

use RuntimeException;

final class DeliveryPackageProcessingException extends RuntimeException {

    public static function fromQTITestLoadingFailure(): DeliveryPackageProcessingException {
        return new self('Failed to load QTI test package');
    }

    public static function fromAttemptToProcessDuplicateDelivery(): DeliveryPackageProcessingException {
        return new self('Delivery was already processed');
    }

}
