<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\ResponseHandler;

class ResponseHandlerFactory
{
    public function create(?Delivery $delivery, array $processingRules, string $tenantId): ResponseHandler
    {
        return new ResponseHandler($delivery, $processingRules, $tenantId);
    }
}
