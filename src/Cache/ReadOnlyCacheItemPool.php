<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Cache;

use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;

class ReadOnlyCacheItemPool implements CacheItemPoolInterface
{
    private CacheItemPoolInterface $parentPool;
    private LoggerInterface $logger;

    public function __construct(CacheItemPoolInterface $parentPool, LoggerInterface $logger)
    {
        $this->parentPool = $parentPool;
        $this->logger = $logger;
    }

    public function getItem($key): CacheItemInterface
    {
        $this->logger->debug(sprintf('[RO CACHE] getItem called with key: %s', $key));

        return $this->parentPool->getItem($key);
    }

    public function getItems(array $keys = []): \Traversable|array
    {
        return $this->parentPool->getItems($keys);
    }

    public function hasItem($key): bool
    {
        $this->logger->debug(sprintf('[RO CACHE] hasItem called with key: %s', $key));

        return $this->parentPool->hasItem($key);
    }

    public function clear(): bool
    {
        return true;
    }

    public function deleteItem($key): bool
    {
        return true;
    }

    public function deleteItems(array $keys): bool
    {
        return true;
    }

    public function save(CacheItemInterface $item): bool
    {
        $this->logger->info(sprintf('[RO CACHE] save called with key: %s', $item->getKey()));

        return true;
    }

    public function saveDeferred(CacheItemInterface $item): bool
    {
        $this->logger->info(sprintf('[RO CACHE] saveDeferred called with key: %s', $item->getKey()));

        return true;
    }

    public function commit(): bool
    {
        $this->logger->info('[RO CACHE] commit called');

        return true;
    }
}
