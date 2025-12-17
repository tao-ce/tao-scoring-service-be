<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ResponseHandler;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\ResponseHandler;
use App\Domain\Exception\ResponseHandlerNotFoundException;
use App\Factory\ResponseHandlerFactory;
use App\Repository\ResponseHandlerRepository;
use App\Service\ResponseHandler\Exception\ResponseHandlerValidatorException;
use Psr\Log\LoggerInterface;
class ResponseHandlerGetter
{
    private array $defaultResponseHandlerProcessingRules;
    public function __construct(
        private ResponseHandlerRepository $repository,
        private ResponseHandlerFactory $responseHandlerFactory,
        private ResponseHandlerProcessingRulesValidator $validator,
        string $defaultResponseHandlerProcessingRules,
        private LoggerInterface $logger
    )
    {
        $this->defaultResponseHandlerProcessingRules = json_decode($defaultResponseHandlerProcessingRules, true);
    }

    public function getByDeliveryAndTenant(Delivery $delivery, string $tenantId): ResponseHandler
    {
        try {
            return $this->repository->findByDeliveryAndTenant($delivery, $tenantId);
        } catch (ResponseHandlerNotFoundException $exception) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Response handler not found with delivery `%s`',
                    $tenantId,
                    $delivery->getTaoIdentifier()
                )
            );
        }

        try {
            return $this->repository->findByDeliveryAndTenant(null, $tenantId);
        } catch (ResponseHandlerNotFoundException $exception) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Default Response handler not found in database',
                    $tenantId
                )
            );
        }

        $this->validateProcessingRules($this->defaultResponseHandlerProcessingRules, $tenantId);

        return $this->responseHandlerFactory->create(
            $delivery,
            $this->defaultResponseHandlerProcessingRules,
            $tenantId);
    }

    private function validateProcessingRules(array $processingRules, string $tenantId): void
    {
        try {
            $this->validator->validate($processingRules);
        } catch (ResponseHandlerValidatorException $e) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] Default Response handler is invalid: `%s`',
                    $tenantId,
                    $e->getMessage()
                )
            );

            throw ResponseHandlerNotFoundException::fromInvalidDefaultResponseHandlerProcessingRules($tenantId);
        }
    }
}
