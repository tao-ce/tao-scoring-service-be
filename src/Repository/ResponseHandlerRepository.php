<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\ResponseHandler;
use App\Domain\Exception\ResponseHandlerNotFoundException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ResponseHandler[] findBy(array $criteria, ?array $orderBy = null, $limit = null, $offset = null)
 * @method ResponseHandler findOneBy(array $criteria, array $orderBy = null)
 */
class ResponseHandlerRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ResponseHandler::class);
    }

    public function findByIdAndTenant(int $id, string $tenantId): ResponseHandler
    {
        $responseHandler = $this->findOneBy([
            'id' => $id,
            'tenantId' => $tenantId,
        ]);

        if (null === $responseHandler) {
            throw ResponseHandlerNotFoundException::fromFindByIdAndTenant($id, $tenantId);
        }

        return $responseHandler;
    }

    public function findByDeliveryAndTenant(?Delivery $delivery, string $tenantId): ResponseHandler
    {
        $responseHandler = $this->findOneBy([
            'delivery' => $delivery,
            'tenantId' => $tenantId,
        ]);

        if (null === $responseHandler) {
            throw ResponseHandlerNotFoundException::fromFindByDeliveryAndTenant($delivery, $tenantId);
        }

        return $responseHandler;
    }

    /**
     * @return ResponseHandler[]
     */
    public function findAllByTenant(string $tenantId): array
    {
        return $this->findBy([
            'tenantId' => $tenantId,
        ]);
    }
}
