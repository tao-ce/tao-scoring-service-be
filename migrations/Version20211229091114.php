<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20211229091114 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create response handlers table';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if (!$schema->hasTable('response_handlers')) {
            $this->addSql('CREATE SEQUENCE response_handlers_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
            $this->addSql('CREATE TABLE response_handlers (id INT NOT NULL, delivery_id INT DEFAULT NULL, tenant_id INT DEFAULT NULL, processing_rules JSON NOT NULL, PRIMARY KEY(id))');
            $this->addSql('CREATE UNIQUE INDEX UNIQ_495E006E12136921 ON response_handlers (delivery_id)');
            $this->addSql('CREATE INDEX IDX_495E006E9033212A ON response_handlers (tenant_id)');
            $this->addSql('COMMENT ON COLUMN response_handlers.processing_rules IS \'(DC2Type:json)\'');
            $this->addSql('ALTER TABLE response_handlers ADD CONSTRAINT FK_495E006E12136921 FOREIGN KEY (delivery_id) REFERENCES deliveries (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
            $this->addSql('ALTER TABLE response_handlers ADD CONSTRAINT FK_495E006E9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        }

        if ($schema->hasTable('deliveries')) {
            $this->addSql('ALTER TABLE deliveries ADD response_handler_id INT DEFAULT NULL');
            $this->addSql('ALTER TABLE deliveries ADD CONSTRAINT FK_6F0785687510D7A3 FOREIGN KEY (response_handler_id) REFERENCES response_handlers (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
            $this->addSql('CREATE UNIQUE INDEX UNIQ_6F0785687510D7A3 ON deliveries (response_handler_id)');
        }
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if ($schema->getTable('deliveries')->hasForeignKey('FK_6F0785687510D7A3')) {
            $this->addSql('ALTER TABLE deliveries DROP CONSTRAINT FK_6F0785687510D7A3');
        }

        if ($schema->hasTable('response_handlers')) {
            $this->addSql('DROP SEQUENCE response_handlers_id_seq CASCADE');
            $this->addSql('DROP TABLE response_handlers');
            $this->addSql('DROP INDEX UNIQ_6F0785687510D7A3');
        }

        if ($schema->getTable('deliveries')->hasColumn('response_handler_id')) {
            $this->addSql('ALTER TABLE deliveries DROP response_handler_id');
        }
    }
}
