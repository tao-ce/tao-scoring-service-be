<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ResponseHandler;

use App\Domain\Entity\ResponseHandler;
use App\Repository\ResponseHandlerRepository;
use App\Service\ResponseHandler\Exception\ResponseHandlerValidatorException;
use Psr\Log\LoggerInterface;
use Throwable;

class ResponseHandlerUpdater
{
    private ResponseHandlerRepository $responseHandlerRepository;
    private ResponseHandlerInUseChecker $responseHandlerInUseChecker;
    private ResponseHandlerProcessingRulesValidator $processingRulesValidator;
    private LoggerInterface $logger;

    public function __construct(
        ResponseHandlerRepository $responseHandlerRepository,
        ResponseHandlerInUseChecker $responseHandlerInUseChecker,
        ResponseHandlerProcessingRulesValidator $processingRulesValidator,
        LoggerInterface $logger
    ) {
        $this->responseHandlerRepository = $responseHandlerRepository;
        $this->responseHandlerInUseChecker = $responseHandlerInUseChecker;
        $this->processingRulesValidator = $processingRulesValidator;
        $this->logger = $logger;
    }

    /**
     * @throws ResponseHandlerInUseException
     * @throws ResponseHandlerValidatorException
     * @throws Throwable
     */
    public function update(int $id, string $tenantId, array $processingRules): ResponseHandler
    {
        try {
            $responseHandler = $this->responseHandlerRepository->findByIdAndTenant($id, $tenantId);

            $this->responseHandlerInUseChecker->ensureResponseHandlerIsNotInUse($responseHandler);
            $this->processingRulesValidator->validate($processingRules);

            $responseHandler->setProcessingRules($processingRules);

            $this->responseHandlerRepository->persist($responseHandler);
            $this->responseHandlerRepository->flush();
        } catch (Throwable $exception) {
            $this->logger->warning(
                sprintf(
                    '[T:%s] Error on attempt to update response handler with ID `%d`: %s',
                    $tenantId,
                    $id,
                    $exception->getMessage()
                )
            );

            throw $exception;
        }

        $this->logger->info(
            sprintf(
                '[T:%s] Response handler with ID `%s` has been updated. New values: %s',
                $tenantId,
                $id,
                json_encode([
                    'processingRules' => $responseHandler->getProcessingRules(),
                ])
            )
        );

        return $responseHandler;
    }
}
