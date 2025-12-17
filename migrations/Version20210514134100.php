<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20210514134100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Pluralize table names';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if ($schema->hasTable('delivery')) {
            $this->addSql('ALTER TABLE delivery RENAME TO deliveries');
            $this->addSql('ALTER SEQUENCE delivery_id_seq RENAME TO deliveries_id_seq');
        }

        if ($schema->hasTable('delivery_execution')) {
            $this->addSql('ALTER TABLE delivery_execution RENAME TO delivery_executions');
            $this->addSql('ALTER SEQUENCE delivery_execution_id_seq RENAME TO delivery_executions_id_seq');
        }

        if ($schema->hasTable('scorable_item')) {
            $this->addSql('ALTER TABLE scorable_item RENAME TO scorable_items');
            $this->addSql('ALTER SEQUENCE scorable_item_id_seq RENAME TO scorable_items_id_seq');
        }

        if ($schema->hasTable('tenant')) {
            $this->addSql('ALTER TABLE tenant RENAME TO tenants');
            $this->addSql('ALTER SEQUENCE tenant_id_seq RENAME TO tenants_id_seq');
        }
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if ($schema->hasTable('deliveries')) {
            $this->addSql('ALTER TABLE deliveries RENAME TO delivery');
            $this->addSql('ALTER SEQUENCE deliveries_id_seq RENAME TO delivery_id_seq');
        }

        if ($schema->hasTable('delivery_executions')) {
            $this->addSql('ALTER TABLE delivery_executions RENAME TO delivery_execution');
            $this->addSql('ALTER SEQUENCE delivery_executions_id_seq RENAME TO delivery_execution_id_seq');
        }

        if ($schema->hasTable('scorable_items')) {
            $this->addSql('ALTER TABLE scorable_items RENAME TO scorable_item');
            $this->addSql('ALTER SEQUENCE scorable_items_id_seq RENAME TO scorable_item_id_seq');
        }

        if ($schema->hasTable('tenants')) {
            $this->addSql('ALTER TABLE tenants RENAME TO tenant');
            $this->addSql('ALTER SEQUENCE tenants_id_seq RENAME TO tenant_id_seq');
        }
    }
}

