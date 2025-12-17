<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\ResponseHandler;

use App\Repository\ResponseHandlerRepository;
use App\Responder\SerializerResponder;
use Doctrine\ORM\ORMException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final class GetResponseHandlersAction
{
    public function __construct(
        private ResponseHandlerRepository $repository,
        private SerializerResponder $responder,
    ) {
    }

    /**
     * @throws ORMException
     */
    public function __invoke(Request $request, string $tenantId): JsonResponse
    {
        return $this->responder->createJsonResponse(
            ['data' => $this->repository->findAllByTenant($tenantId)]
        );
    }
}
