<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ResponseHandler;

use App\Domain\Entity\Delivery;
use Exception;

class ResponseHandlerInUseException extends Exception
{
    public static function forMatchAllResponseHandler(int $numDeliveriesUsingResponseHandler): self
    {
        return new self(
            sprintf('Default response handler is currently in use by %d delivery(-ies)', $numDeliveriesUsingResponseHandler)
        );
    }

    public static function forMatchDeliveryResponseHandler(Delivery $delivery): self
    {
        return new self(
            sprintf('Response handler for delivery with ID `%s` is in use', $delivery->getTaoIdentifier())
        );
    }
}
