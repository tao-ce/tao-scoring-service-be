<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Command;

use App\Ags\AgsScoreSender;
use App\Domain\Message\Command\SendAgsStatusUpdateCommand;
use App\Qti\AssessmentResult\Extractor\ScoreExtractor;
use App\Qti\AssessmentResult\Update\Calculation\AssessmentResultCalculator;
use App\Qti\AssessmentResult\Xml\AssessmentResultXmlParser;
use App\Repository\DeliveryExecutionRepository;
use Doctrine\ORM\NonUniqueResultException;
use League\Flysystem\FileNotFoundException;
use OAT\Library\Lti1p3Core\Exception\LtiExceptionInterface;
use Psr\Log\LoggerInterface;
use qtism\data\storage\xml\XmlStorageException;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

class SendAgsStatusUpdateCommandHandler implements MessageHandlerInterface
{
    public function __construct(
        private AgsScoreSender $agsScoreSender,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @throws NonUniqueResultException
     */
    public function __invoke(SendAgsStatusUpdateCommand $command): void
    {
        $deliveryExecution = $command->getDeliveryExecution();

        if ($deliveryExecution->getLtiAgsClaim() === []) {
            $this->logger->debug(sprintf(
                'AGS claim is not defined for the Delivery Execution with Tao Identifier %d',
                $deliveryExecution->getTaoIdentifier(),
            ));

            return;
        }

        $this->agsScoreSender->send(
            $deliveryExecution,
            null,
            null
        );

        $this->logger->debug(sprintf(
            'Done sending AGS status update for Delivery Execution with Tao Identifier `%d`',
            $deliveryExecution->getTaoIdentifier()
        ));
    }
}
