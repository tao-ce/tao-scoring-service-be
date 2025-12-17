<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ResponseHandler;

use App\Domain\Exception\ResponseHandlerNotFoundException;
use App\Repository\ResponseHandlerRepository;
use Doctrine\ORM\Exception\ORMException;
use Psr\Log\LoggerInterface;
use Throwable;

class ResponseHandlerDeleter
{
    private ResponseHandlerRepository $responseHandlerRepository;
    private ResponseHandlerInUseChecker $responseHandlerInUseChecker;
    private LoggerInterface $logger;

    public function __construct(
        ResponseHandlerRepository $responseHandlerRepository,
        ResponseHandlerInUseChecker $responseHandlerInUseChecker,
        LoggerInterface $logger
    ) {
        $this->responseHandlerRepository = $responseHandlerRepository;
        $this->responseHandlerInUseChecker = $responseHandlerInUseChecker;
        $this->logger = $logger;
    }

    /**
     * @throws ResponseHandlerNotFoundException
     * @throws ResponseHandlerInUseException
     * @throws ORMException
     */
    public function delete(int $id, string $tenantId): void
    {
        try {
            $responseHandler = $this->responseHandlerRepository->findByIdAndTenant($id, $tenantId);

            $this->responseHandlerInUseChecker->ensureResponseHandlerIsNotInUse($responseHandler);

            $this->responseHandlerRepository->delete($responseHandler);
            $this->responseHandlerRepository->flush();
        } catch (Throwable $exception) {
            $this->logger->warning(
                sprintf(
                    '[T:%s] Error on attempt to delete response handler with ID `%d`: %s',
                    $tenantId,
                    $id,
                    $exception->getMessage()
                )
            );

            throw $exception;
        }


        $this->logger->info(
            sprintf('[T:%s] Response handler with ID `%d` has been deleted', $tenantId, $id)
        );
    }
}
