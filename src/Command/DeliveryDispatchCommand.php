<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Command;

use App\Domain\Exception\DeliveryNotFoundException;
use App\Qti\AssessmentTest\AssessmentTestProcessor;
use App\Qti\AssessmentTest\Collection\AssessmentTestCollection;
use App\Qti\AssessmentTest\Exception\AssessmentTestProcessorException;
use App\Qti\AssessmentTest\Loader\AssessmentTestLoaderInterface;
use App\Qti\AssessmentTest\Package\Processor\Exception\DeliveryPackageProcessingException;
use App\Repository\DeliveryRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

class DeliveryDispatchCommand extends Command
{
    protected const ARGUMENT_TENANT_ID = 'tenantId';
    protected const ARGUMENT_TAO_IDENTIFIER = 'taoIdentifier';

    public const NAME = 'app:delivery:dispatch';

    public function __construct(
        private readonly AssessmentTestLoaderInterface $testLoader,
        private readonly AssessmentTestProcessor $assessmentTestProcessor,
        private readonly DeliveryRepository $deliveryRepository,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct(static::NAME);
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Manually trigger CreateDeliveryCommand')
            ->addArgument(self::ARGUMENT_TENANT_ID, InputArgument::REQUIRED, 'Tenant identifier')
            ->addArgument(self::ARGUMENT_TAO_IDENTIFIER, InputArgument::REQUIRED, 'taoIdentifier');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Dispatch delivery');

        $taoIdentifier = $input->getArguments()[self::ARGUMENT_TENANT_ID];
        $tenantId = $input->getArguments()[self::ARGUMENT_TAO_IDENTIFIER];

        try {
            $assessmentTestCollection = $this->loadTests($tenantId, $taoIdentifier);
            $delivery = $this->deliveryRepository->findByTaoIdentifier($tenantId, $taoIdentifier);
            $this->assessmentTestProcessor->process($assessmentTestCollection, $delivery);
        } catch (DeliveryPackageProcessingException|DeliveryNotFoundException|AssessmentTestProcessorException $exception) {
            $this->logger->info(
                sprintf(
                    '[T:%s] Processing of delivery `%s` has been cancelled: %s',
                    $tenantId,
                    $taoIdentifier,
                    $exception->getMessage()
                )
            );

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function loadTests(string $taoDeliveryId, string $tenantId): AssessmentTestCollection
    {
        try {
            $assessmentTestCollection = $this->testLoader->loadByDeliveryIdWitLocalizedTests($taoDeliveryId);
        } catch (Throwable $exception) {
            $this->logger->error(
                sprintf(
                    '[T:%s] Unable to load QTI test of delivery `%s`: %s',
                    $tenantId,
                    $taoDeliveryId,
                    $exception->getMessage()
                )
            );

            throw new DeliveryPackageProcessingException();
        }

        return $assessmentTestCollection;
    }
}
