<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Command\Migration;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Doctrine\DBAL\Connection;

class MigrateTenantsIdsCommand extends Command
{
    public const NAME = 'tenants:migrate';
    private $connection;

    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName(self::NAME)
            ->setDescription('Migrate tenants ids with real ids from Environment Manager');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {

        try {
            $queryDeliveries = $this->connection->prepare('UPDATE deliveries de SET tenant_id = te.tenant_id FROM tenants te WHERE te.id::varchar = de.tenant_id ');
            $resultDeliveries = $queryDeliveries->executeQuery();
            $output->writeln('Migrated ' . $resultDeliveries->rowCount() . ' deliveries with real tenant ids');

            $queryRH = $this->connection->prepare('UPDATE response_handlers de SET tenant_id = te.tenant_id FROM tenants te WHERE te.id::varchar = de.tenant_id ');
            $resultRH = $queryRH->executeQuery();
            $output->writeln('Migrated ' . $resultRH->rowCount() . ' Response Handlers with real tenant ids');
        } catch (\Throwable $err) {
            $output->writeln('Error migrating deliveries with real tenant ids with error: ' . $err->getMessage());
        }

        return Command::SUCCESS;
    }
}
