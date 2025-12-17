<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20240423211622 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );


        $this->addSql('DROP SEQUENCE tenants_id_seq CASCADE');
        $this->addSql('DROP TABLE tenants');
        $this->addSql('DROP INDEX idx_6f0785689033212a');
        $this->addSql('DROP INDEX uniq_c345214ad43977c5');
        $this->addSql('ALTER TABLE delivery_executions ADD attempt INT DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX tao_identifier_attempt_idx ON delivery_executions (tao_identifier, attempt)');
        $this->addSql('DROP INDEX idx_495e006e9033212a');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        $this->addSql('CREATE SEQUENCE tenants_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE tenants (id SERIAL NOT NULL, tenant_id VARCHAR(255) NOT NULL, tao_host_name VARCHAR(255) DEFAULT NULL, type VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('DROP INDEX tao_identifier_attempt_idx');
        $this->addSql('ALTER TABLE delivery_executions DROP attempt');
        $this->addSql('CREATE UNIQUE INDEX uniq_c345214ad43977c5 ON delivery_executions (tao_identifier)');
        $this->addSql('CREATE INDEX idx_495e006e9033212a ON response_handlers (tenant_id)');
        $this->addSql('CREATE INDEX idx_6f0785689033212a ON deliveries (tenant_id)');
    }
}
