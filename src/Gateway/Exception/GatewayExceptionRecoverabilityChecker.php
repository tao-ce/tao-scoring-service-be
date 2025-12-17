<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Gateway\Exception;

use Throwable;

class GatewayExceptionRecoverabilityChecker
{
    public function isExceptionRecoverable(Throwable $exception): bool
    {
        if ($this->isTimeoutException($exception)) {
            return true;
        }

        if ($this->isCertificateVerificationException($exception)) {
            return true;
        }

        return false;
    }

    private function isTimeoutException(Throwable $exception): bool
    {
        return false !== strpos($exception->getMessage(), 'cURL error 28:');
    }

    private function isCertificateVerificationException(Throwable $exception): bool
    {
        return false !== strpos($exception->getMessage(), 'cURL error 77:');
    }
}
