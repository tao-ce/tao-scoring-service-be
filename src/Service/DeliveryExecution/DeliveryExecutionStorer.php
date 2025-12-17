<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\DeliveryExecution;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Exception\DeliveryExecutionStorerException;
use App\Repository\DeliveryExecutionRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Psr\Log\LoggerInterface;
use Throwable;

class DeliveryExecutionStorer
{
    public function __construct(
        private DeliveryExecutionRepository $deliveryExecutionRepository,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @throws DeliveryExecutionStorerException
     */
    public function store(DeliveryExecution $deliveryExecution): void
    {
        try {
            $this->deliveryExecutionRepository->persist($deliveryExecution);
            $this->deliveryExecutionRepository->flush();
        } catch (Throwable $exception) {
            $errorMessage = $this->getErrorMessage($deliveryExecution->getTenantId(), $exception);
            $this->logger->error($errorMessage);

            throw DeliveryExecutionStorerException::fromUnableStore(
                $deliveryExecution->getTenantId(),
                $exception,
                !$exception instanceof UniqueConstraintViolationException
            );
        }
    }

    private function getErrorMessage(string $tenantId, Throwable $exception): string
    {
        return sprintf(
            '[T:%s] Error during storing data to database: %s',
            $tenantId,
            $exception->getMessage()
        );
    }
}
