<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Result;

use App\Domain\Entity\DeliveryExecution;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Service\Result\Submitter\ResultSubmitterInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

class ResultSubmitterRegistry
{
    /** @var ResultSubmitterInterface[] */
    private array $resultSubmitters = [];
    private LoggerInterface $logger;

    public function __construct(iterable $resultSubmitters, LoggerInterface $logger)
    {
        foreach ($resultSubmitters as $resultSubmitter) {
            $this->resultSubmitters[] = $resultSubmitter;
        }

        $this->logger = $logger;
    }

    public function submitResult(
        AssessmentResultUpdate $resultUpdate,
        DeliveryExecution $deliveryExecution,
        ?AssessmentResultUpdate $oldResultUpdate = null
    ): void
    {
        $submitter = $this->findSubmitter($deliveryExecution);

        $this->logger->info(
            sprintf(
                '[T:%s] Results of delivery execution `%s` will be submitted by submitter `%s`',
                $deliveryExecution->getDelivery()->getTenantId(),
                $deliveryExecution->getTaoIdentifier(),
                get_class($submitter)
            )
        );

        $submitter->submit($resultUpdate, $deliveryExecution, $oldResultUpdate);
    }

    private function findSubmitter(DeliveryExecution $deliveryExecution): ResultSubmitterInterface
    {
        foreach ($this->resultSubmitters as $submitter) {
            if ($submitter->canSubmit($deliveryExecution)) {
                return $submitter;
            }
        }

        throw new RuntimeException('Unable to find suitable result submitter');
    }
}
