<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Result\Submitter;

use App\Domain\Entity\DeliveryExecution;
use App\Factory\ManualResultsMessageFactory;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

class SolarResultSubmitter implements ResultSubmitterInterface
{
    public function __construct(
        private ManualResultsMessageFactory $factory,
        private MessageBusInterface $messageBus,
        private LoggerInterface $logger,
    ) {
    }

    public function canSubmit(DeliveryExecution $deliveryExecution): bool
    {
        return true;
    }

    public function submit(
        AssessmentResultUpdate $resultUpdate,
        DeliveryExecution $deliveryExecution,
        ?AssessmentResultUpdate $oldResultUpdate
    ): void
    {
        $message = $this->factory->createMessage($resultUpdate, $deliveryExecution, $oldResultUpdate);
        $this->messageBus->dispatch($message);

        $this->logger->debug(
            sprintf(
                '[T:%s] PubSub message with results of delivery execution `%s` has been published',
                $deliveryExecution->getTenantId(),
                $deliveryExecution->getTaoIdentifier(),
            )
        );
    }
}
