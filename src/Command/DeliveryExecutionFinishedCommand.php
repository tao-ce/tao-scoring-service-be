<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Command;

use OAT\Library\GraderMessengerBridge\Message\Event\DeliveryExecutionFinishedEvent;
use OAT\Library\GraderMessengerBridge\Message\Event\DeliveryExecutionFinishedEventInterface;
use App\Factory\MessageFactory;
use App\MessageHandler\MessageHandlerInterface;
use Exception;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use ReflectionClass;

class DeliveryExecutionFinishedCommand extends Command
{
    protected const ARGUMENT_TENANT_ID = 'tenantId';
    protected const ARGUMENT_DELIVERY_ID = 'deliveryId';
    protected const ARGUMENT_DELIVER_EXECUTION_ID = 'deliveryExecutionId';
    protected const ARGUMENT_TEST_TAKER_ID = 'testTakerId';
    protected const OPTION_TEST_TAKER_GROUP_IDS = 'testTakerGroupIds';
    private const OPTION_LOCALE = 'locale';
    private const OPTION_CLIENT_ID = 'clientId';
    private const OPTION_ORIGINAL_ISSUER= 'originalIssuer';
    private const OPTION_AGS = 'ags';
    private const OPTION_ATTEMPT = 'attempt';
    private const OPTION_USE_MESSENGER = 'use-messenger';
    private const OPTION_CLIENT_ID_DEFAULT = 'devkit-deliver-be-local-dev-acc.nextgen-stack-local';
    private const OPTION_ORIGINAL_ISSUER_DEFAULT= 'https://devkit.ngs.test/platform';

    private MessageHandlerInterface $handler;
    private MessageBusInterface $messageBus;
    private MessageFactory $messageFactory;
    
    public const NAME = 'app:execution:publish';

    public function __construct(
        MessageHandlerInterface $handler,
        MessageBusInterface $messageBus,
        MessageFactory $messageFactory
    ) {
        $this->handler = $handler;
        $this->messageBus = $messageBus;
        $this->messageFactory = $messageFactory;

        parent::__construct(static::NAME);
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Manually trigger delivery published event')
            ->setHelp('This command manually invokes DeliveryPublishedEvent')
            ->addArgument(self::ARGUMENT_TENANT_ID, InputArgument::REQUIRED, 'Tenant identifier')
            ->addArgument(self::ARGUMENT_DELIVERY_ID, InputArgument::REQUIRED, 'Delivery ID')
            ->addArgument(self::ARGUMENT_DELIVER_EXECUTION_ID, InputArgument::REQUIRED, 'Delivery execution ID')
            ->addArgument(self::ARGUMENT_TEST_TAKER_ID, InputArgument::REQUIRED, 'Test taker ID')
            ->addOption(self::OPTION_TEST_TAKER_GROUP_IDS, null, InputOption::VALUE_OPTIONAL, 'Test taker GROUP IDs', [])
            ->addOption(self::OPTION_LOCALE, null, InputOption::VALUE_OPTIONAL,  'Delivery execution locale', null)
            ->addOption(self::OPTION_CLIENT_ID, null, InputOption::VALUE_OPTIONAL,  'Lti CLient ID', self::OPTION_CLIENT_ID_DEFAULT)
            ->addOption(self::OPTION_ORIGINAL_ISSUER, null, InputOption::VALUE_OPTIONAL,  'LTI original issuer', self::OPTION_ORIGINAL_ISSUER_DEFAULT)
            ->addOption(self::OPTION_AGS, null, InputOption::VALUE_OPTIONAL,  'AGS settings', null)
            ->addOption(self::OPTION_ATTEMPT, null, InputOption::VALUE_OPTIONAL,  'Attempt number', 1)
            ->addOption(self::OPTION_USE_MESSENGER, null, null, 'Use messenger instead of immediate message processing')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Publishing execution');

        $arguments = $input->getArguments();
        $options = $input->getOptions();

        try {
            if ($input->getOption(self::OPTION_USE_MESSENGER)) {
                
                $message = $this->factoryMessage($arguments, $options);
                
                $this->messageBus->dispatch($message);
                $io->success('Scheduled for asynchronous handling.');
            } else {
                $message = $this->createMessage($arguments, $options);
                
                $this->handler->__invoke($message);
                $io->success('Message handled.');
            }
        } catch (Exception $exception) {
            $io->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
    
    protected function getEventClass(): string
    {
        return DeliveryExecutionFinishedEvent::class;
    }

    private function factoryMessage(array $arguments, array $options): Envelope {
        return $this->messageFactory->create(
            $this->getEventClass(),
            $this->getArguments($arguments, $options)
        );
    }

    private function createMessage(array $arguments, array $options): DeliveryExecutionFinishedEventInterface {

        $eventClass = $this->getEventClass();
        $reflection = new ReflectionClass($eventClass);
        
        if (!$reflection->implementsInterface(DeliveryExecutionFinishedEventInterface::class)) {
            throw new Exception('Unsupported event');
        }
        
        return new $eventClass(
            ...$this->getArguments($arguments, $options)
        );
    }

    protected function getArguments(array $arguments, array $options): array
    {
        return [
            $arguments[self::ARGUMENT_TENANT_ID],
            $arguments[self::ARGUMENT_DELIVERY_ID],
            $arguments[self::ARGUMENT_DELIVER_EXECUTION_ID],
            $arguments[self::ARGUMENT_TEST_TAKER_ID],
            $options[self::OPTION_TEST_TAKER_GROUP_IDS],
            $options[self::OPTION_CLIENT_ID],
            $options[self::OPTION_ORIGINAL_ISSUER],
            $options[self::OPTION_AGS],
            $options[self::OPTION_ATTEMPT],
            $options[self::OPTION_LOCALE],
        ];
    }
}
