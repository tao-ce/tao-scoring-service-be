<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Domain\Entity\Delivery;
use DomainException;

class ResponseHandlerNotFoundException extends DomainException
{
    public static function fromFindByDeliveryAndTenant(?Delivery $delivery, string $tenantId): self
    {
        $subject = $delivery ?
            sprintf('Response Handler for Delivery with ID `%s`', $delivery->getTaoIdentifier()) :
            'Default Response Handler';

        return new self(sprintf('[T:%s] %s does not exist', $tenantId, $subject));
    }

    public static function fromFindByIdAndTenant(int $id, string $tenantId): self
    {
        return new self(sprintf('[T:%s] Response Handler with ID `%d` does not exist', $tenantId, $id));
    }

    public static function fromInvalidDefaultResponseHandlerProcessingRules(string $tenantId): self
    {
        return new self(sprintf('[T:%s] Not able to  create default response handler doe to invalid processing rules', $tenantId));
    }
}
