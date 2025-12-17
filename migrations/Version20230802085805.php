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
final class Version20230802085805 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove foreign key constraint on tenant_id column in deliveries table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deliveries DROP CONSTRAINT fk_6f0785689033212a');
        $this->addSql('ALTER TABLE deliveries ALTER COLUMN tenant_id TYPE VARCHAR(255), ALTER COLUMN tenant_id SET NOT NULL');

        $this->addSql('ALTER TABLE response_handlers DROP CONSTRAINT fk_495e006e9033212a');
        $this->addSql('ALTER TABLE response_handlers ALTER COLUMN tenant_id TYPE VARCHAR(255), ALTER COLUMN tenant_id SET NOT NULL');

        $this->write('Please run the migration script which will update tenant_id column in deliveries and response_handlers tables to contain original tenant_id values instead of tenant ids');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deliveries ALTER COLUMN tenant_id TYPE int USING (tenant_id::integer)');
        $this->addSql('ALTER TABLE deliveries ADD CONSTRAINT FK_6F0785689033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('ALTER TABLE response_handlers ALTER COLUMN tenant_id TYPE int USING (tenant_id::integer)');
        $this->addSql('ALTER TABLE response_handlers ADD CONSTRAINT FK_495E006E9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) NOT DEFERRABLE INITIALLY IMMEDIATE');

    }
}
