<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ResponseHandler;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\ResponseHandler;
use App\Domain\Exception\ResponseHandlerNotFoundException;
use App\Factory\ResponseHandlerFactory;
use App\Repository\DeliveryRepository;
use App\Repository\ResponseHandlerRepository;
use App\Service\ResponseHandler\Exception\ResponseHandlerValidatorException;
use Psr\Log\LoggerInterface;
use Throwable;

class ResponseHandlerCreator
{
    private DeliveryRepository $deliveryRepository;
    private ResponseHandlerProcessingRulesValidator $processingRulesValidator;
    private ResponseHandlerFactory $responseHandlerFactory;
    private ResponseHandlerRepository $responseHandlerRepository;
    private LoggerInterface $logger;

    public function __construct(
        DeliveryRepository $deliveryRepository,
        ResponseHandlerProcessingRulesValidator $processingRulesValidator,
        ResponseHandlerFactory $responseHandlerFactory,
        ResponseHandlerRepository $responseHandlerRepository,
        LoggerInterface $logger
    ) {
        $this->deliveryRepository = $deliveryRepository;
        $this->processingRulesValidator = $processingRulesValidator;
        $this->responseHandlerFactory = $responseHandlerFactory;
        $this->responseHandlerRepository = $responseHandlerRepository;
        $this->logger = $logger;
    }

    /**
     * @throws ResponseHandlerAlreadyExistsException
     * @throws ResponseHandlerValidatorException
     */
    public function create(string $matchDeliveryPattern, array $processingRules, string $tenantId): ResponseHandler
    {
        try {
            $delivery = $this->getDelivery($matchDeliveryPattern, $tenantId);
            $this->ensureResponseHandlerDoesNotExist($delivery, $tenantId);
            $this->processingRulesValidator->validate($processingRules);

            $responseHandler = $this->responseHandlerFactory->create($delivery, $processingRules, $tenantId);
            $this->responseHandlerRepository->persist($responseHandler);
            $this->responseHandlerRepository->flush();
        } catch (Throwable $exception) {
            $this->logger->warning(
                sprintf(
                    '[T:%s] Error on attempt to create response handler (%s): %s',
                    $tenantId,
                    $matchDeliveryPattern,
                    $exception->getMessage()
                )
            );

            throw $exception;
        }

        $this->logger->info(
            sprintf(
                '[T:%s] Response handler (%s) with processing rules `%s` has been created',
                $tenantId,
                $matchDeliveryPattern,
                json_encode($processingRules)
            )
        );

        return $responseHandler;
    }

    /**
     * @throws ResponseHandlerAlreadyExistsException
     */
    private function ensureResponseHandlerDoesNotExist(?Delivery $delivery, string $tenantId): void
    {
        try {
            $this->responseHandlerRepository->findByDeliveryAndTenant($delivery, $tenantId);
        } catch (ResponseHandlerNotFoundException $exception) {
            return;
        }

        throw new ResponseHandlerAlreadyExistsException($delivery, $tenantId);
    }

    private function getDelivery(string $matchDeliveryPattern, string $tenantId): ?Delivery
    {
        if (ResponseHandler::MATCH_ALL_PATTERN === $matchDeliveryPattern) {
            return null;
        }

        return $this->deliveryRepository->findByTaoIdentifier($matchDeliveryPattern, $tenantId);
    }
}
