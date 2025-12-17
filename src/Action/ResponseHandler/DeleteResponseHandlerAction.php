<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\ResponseHandler;

use App\Domain\Exception\ResponseHandlerNotFoundException;
use App\Responder\SerializerResponder;
use App\Service\ResponseHandler\ResponseHandlerDeleter;
use App\Service\ResponseHandler\ResponseHandlerInUseException;
use Doctrine\ORM\ORMException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class DeleteResponseHandlerAction
{
    public function __construct(
        private ResponseHandlerDeleter $responseHandlerDeleter,
        private SerializerResponder $responder,
    ) {}

    /**
     * @throws ORMException
     */
    public function __invoke(Request $request, int $id, string $tenantId): Response
    {

        try {
            $this->responseHandlerDeleter->delete($id, $tenantId);
        } catch (ResponseHandlerNotFoundException $exception) {
            throw new NotFoundHttpException(sprintf('Response handler with ID `%d` does not exist', $id));
        } catch (ResponseHandlerInUseException $exception) {
            throw new ConflictHttpException($exception->getMessage());
        }

        return $this->responder->createJsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
