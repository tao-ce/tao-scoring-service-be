<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\ResponseHandler;

use App\Domain\Exception\ResponseHandlerNotFoundException;
use App\Responder\SerializerResponder;
use App\Service\ResponseHandler\Exception\ResponseHandlerValidatorException;
use App\Service\ResponseHandler\ResponseHandlerInUseException;
use App\Service\ResponseHandler\ResponseHandlerUpdater;
use App\Validator\ResponseHandler\PatchResponseHandlerRequestValidator;
use Doctrine\ORM\ORMException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

final class PatchResponseHandlerAction
{
    public function __construct(
        private PatchResponseHandlerRequestValidator $validator,
        private ResponseHandlerUpdater $responseHandlerUpdater,
        private SerializerResponder $responder,
    ) {}

    /**
     * @throws Throwable
     * @throws ORMException
     */
    public function __invoke(Request $request, int $id, string $tenantId): Response
    {
        $processingRules = $this->validator->getProcessingRules($request);

        try {
            $updatedResponseHandler = $this->responseHandlerUpdater
                ->update($id, $tenantId, $processingRules);
        } catch (ResponseHandlerNotFoundException $exception) {
            throw new NotFoundHttpException(sprintf('Response handler with ID `%d` does not exist', $id));
        } catch (ResponseHandlerInUseException $exception) {
            throw new ConflictHttpException($exception->getMessage());
        } catch (ResponseHandlerValidatorException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }

        return $this->responder->createJsonResponse(['data' => $updatedResponseHandler]);
    }
}
