<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\ResponseHandler;

use App\Domain\Exception\DeliveryNotFoundException;
use App\Responder\SerializerResponder;
use App\Service\ResponseHandler\Exception\ResponseHandlerValidatorException;
use App\Service\ResponseHandler\ResponseHandlerAlreadyExistsException;
use App\Service\ResponseHandler\ResponseHandlerCreator;
use App\Validator\ResponseHandler\PostResponseHandlerRequestValidator;
use Doctrine\ORM\ORMException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class PostResponseHandlerAction
{
    public function __construct(
        private PostResponseHandlerRequestValidator $validator,
        private ResponseHandlerCreator $responseHandlerCreator,
        private SerializerResponder $responder,
    ) {
    }

    /**
     * @throws ORMException
     */
    public function __invoke(Request $request, string $tenantId): JsonResponse
    {
        try {
            $matchDeliveryPattern = $this->validator
                ->getMatchDeliveryPattern($request);

            $responseHandler = $this->responseHandlerCreator
                ->create(
                    $this->validator->getMatchDeliveryPattern($request),
                    $this->validator->getProcessingRules($request),
                    $tenantId,
                );
        } catch (ResponseHandlerAlreadyExistsException | ResponseHandlerValidatorException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        } catch (DeliveryNotFoundException $exception) {
            throw new NotFoundHttpException(sprintf('Delivery with ID `%s` does not exist', $matchDeliveryPattern));
        }

        return $this->responder->createJsonResponse(
            ['data' => $responseHandler],
            Response::HTTP_CREATED
        );
    }
}
