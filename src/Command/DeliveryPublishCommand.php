<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Command;

use OAT\Library\GraderMessengerBridge\Message\Event\DeliveryPublishedEventInterface;
use App\Factory\MessageFactory;
use App\MessageHandler\MessageHandlerInterface;
use Exception;
use OAT\Library\GraderMessengerBridge\Message\Event\DeliveryPublishedEvent;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use ReflectionClass;

class DeliveryPublishCommand extends Command
{
    protected const ARGUMENT_TENANT_ID = 'tenantId';
    protected const ARGUMENT_TAO_IDENTIFIER = 'taoIdentifier';
    private const ARGUMENT_LOCALE = 'locale';
    private const OPTION_USE_MESSENGER = 'use-messenger';

    private MessageHandlerInterface $handler;
    private MessageBusInterface $messageBus;
    private MessageFactory $messageFactory;
    
    public const NAME = 'app:delivery:publish';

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
            ->addArgument(self::ARGUMENT_TAO_IDENTIFIER, InputArgument::REQUIRED, 'taoIdentifier')
            ->addArgument(self::ARGUMENT_LOCALE, InputArgument::REQUIRED, 'locale')
            ->addOption(self::OPTION_USE_MESSENGER, null, null, 'Use messenger instead of immediate message processing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Publishing delivery');

        $arguments = $input->getArguments();

        try {
            if ($input->getOption(self::OPTION_USE_MESSENGER)) {
                
                $message = $this->factoryMessage($arguments);
                
                $this->messageBus->dispatch($message);
                $io->success('Scheduled for asynchronous handling.');
            } else {
                $message = $this->createMessage($arguments);
                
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
        return DeliveryPublishedEvent::class;
    }
    
    protected function getArguments(array $arguments): array
    {
        return [
            $arguments[self::ARGUMENT_TENANT_ID],
            $arguments[self::ARGUMENT_TAO_IDENTIFIER],
            [],
            $arguments[self::ARGUMENT_LOCALE],
        ];
    }

    private function factoryMessage(array $arguments): Envelope {
        return $this->messageFactory->create(
            $this->getEventClass(),
            $this->getArguments($arguments)
        );
    }

    private function createMessage(array $arguments): DeliveryPublishedEventInterface {
        $eventClass = $this->getEventClass();
        $reflection = new ReflectionClass($eventClass);
        
        if (!$reflection->implementsInterface(DeliveryPublishedEventInterface::class)) {
            throw new Exception('Unsupported event');
        }
        
        return new $eventClass(
            ...$this->getArguments($arguments)
        );
    }
}
