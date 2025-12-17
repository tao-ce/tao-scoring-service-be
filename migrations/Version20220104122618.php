<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20220104122618 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove redundant property';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if (!$schema->hasTable('deliveries')) {
            return;
        }

        if (!$schema->getTable('deliveries')->hasColumn('response_handler_id')) {
            return;
        }

        $this->addSql('ALTER TABLE deliveries DROP CONSTRAINT fk_6f0785687510d7a3');
        $this->addSql('DROP INDEX uniq_6f0785687510d7a3');
        $this->addSql('ALTER TABLE deliveries DROP response_handler_id');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if (!$schema->hasTable('deliveries')) {
            return;
        }

        if ($schema->getTable('deliveries')->hasColumn('response_handler_id')) {
            return;
        }

        $this->addSql('ALTER TABLE deliveries ADD response_handler_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE deliveries ADD CONSTRAINT FK_6F0785687510D7A3 FOREIGN KEY (response_handler_id) REFERENCES response_handlers (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6F0785687510D7A3 ON deliveries (response_handler_id)');
    }
}
