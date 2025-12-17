<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ResponseHandler;

use App\Domain\Entity\Delivery;
use Exception;

class ResponseHandlerAlreadyExistsException extends Exception
{
    public function __construct(?Delivery $delivery, string $tenantId)
    {
        $target = $delivery ?
            sprintf('Response Handler for delivery `%s`', $delivery->getTaoIdentifier()) :
            'Default Response Handler';

        parent::__construct(sprintf('[T:%s] %s already exist', $tenantId, $target));
    }
}
