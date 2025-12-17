<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler;

use App\Domain\Exception\AbstractUnrecoverableMessageException;
use App\Domain\Message\AbstractTenantAwareMessage;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Throwable;

abstract class AbstractMessageHandler implements MessageHandlerInterface
{
    public function __construct(
        private Connection $connection,
        protected LoggerInterface $logger
    ) {
    }

    /**
     * @throws Throwable
     */
    public function __invoke($message): void
    {
        $logContext = [
            'message' => get_class($message),
            'handler' => get_class($this),
            'payload' => serialize($message),
        ];

        $messagePrefix = '';
        if ($message instanceof AbstractTenantAwareMessage) {
            $messagePrefix = sprintf('[T:%s] ', $message->getTenantId());
        }

        $this->logger->debug(sprintf('%sHandling message', $messagePrefix), $logContext);

        $this->connection->beginTransaction();

        try {
            $this->handleMessage($message);
            $this->connection->commit();
        } catch (AbstractUnrecoverableMessageException $exception) {
            $this->logger->debug(
                sprintf('%sUnrecoverable exception: %s', $messagePrefix, $exception->getMessage()),
                $logContext
            );
        } catch (Throwable $exception) {
            $this->connection->rollBack();

            $this->logger->debug(
                sprintf('%sMessage handling failed, rolling back database modifications', $messagePrefix),
                $logContext
            );

            throw $exception;
        }

        $this->logger->debug(sprintf('%sDone handling message', $messagePrefix), $logContext);
    }

    abstract protected function handleMessage($message): void;
}
