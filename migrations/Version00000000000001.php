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
final class Version00000000000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Init database schema';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SEQUENCE deliveries_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE delivery_executions_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE response_handlers_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE scorable_items_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE deliveries (id INT NOT NULL, tenant_id INT DEFAULT NULL, tao_identifier VARCHAR(255) NOT NULL, tao_test_identifier VARCHAR(255) NOT NULL, test_title VARCHAR(255) NOT NULL, test_qti_identifier VARCHAR(255) NOT NULL, eligible_engines JSON DEFAULT \'[]\' NOT NULL, received_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6F078568D43977C5 ON deliveries (tao_identifier)');
        $this->addSql('CREATE INDEX IDX_6F0785689033212A ON deliveries (tenant_id)');
        $this->addSql('CREATE TABLE delivery_executions (id INT NOT NULL, delivery_id INT DEFAULT NULL, tao_identifier VARCHAR(255) NOT NULL, tao_test_taker_identifier VARCHAR(255) NOT NULL, tao_test_taker_group_identifier VARCHAR(255) DEFAULT NULL, lti_client_id VARCHAR(255) DEFAULT NULL, lti_platform_issuer VARCHAR(255) DEFAULT NULL, lti_ags_claim TEXT DEFAULT NULL, assessment_result_path VARCHAR(255) NOT NULL, status VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_C345214AD43977C5 ON delivery_executions (tao_identifier)');
        $this->addSql('CREATE INDEX IDX_C345214A12136921 ON delivery_executions (delivery_id)');
        $this->addSql('COMMENT ON COLUMN delivery_executions.lti_ags_claim IS \'(DC2Type:array)\'');
        $this->addSql('CREATE TABLE response_handlers (id INT NOT NULL, delivery_id INT DEFAULT NULL, tenant_id INT DEFAULT NULL, processing_rules JSON NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_495E006E12136921 ON response_handlers (delivery_id)');
        $this->addSql('CREATE INDEX IDX_495E006E9033212A ON response_handlers (tenant_id)');
        $this->addSql('CREATE TABLE scorable_items (id INT NOT NULL, delivery_execution_id INT DEFAULT NULL, qti_identifier VARCHAR(255) NOT NULL, response JSON DEFAULT NULL, status VARCHAR(255) NOT NULL, outcome_declarations TEXT NOT NULL, schedule TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_C09AF52AC891AC40 ON scorable_items (delivery_execution_id)');
        $this->addSql('COMMENT ON COLUMN scorable_items.outcome_declarations IS \'(DC2Type:array)\'');
        $this->addSql('CREATE TABLE tenants (id SERIAL NOT NULL, tenant_id VARCHAR(255) NOT NULL, tao_host_name VARCHAR(255) DEFAULT NULL, type VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('ALTER TABLE deliveries ADD CONSTRAINT FK_6F0785689033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE delivery_executions ADD CONSTRAINT FK_C345214A12136921 FOREIGN KEY (delivery_id) REFERENCES deliveries (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE response_handlers ADD CONSTRAINT FK_495E006E12136921 FOREIGN KEY (delivery_id) REFERENCES deliveries (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE response_handlers ADD CONSTRAINT FK_495E006E9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE scorable_items ADD CONSTRAINT FK_C09AF52AC891AC40 FOREIGN KEY (delivery_execution_id) REFERENCES delivery_executions (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP SEQUENCE deliveries_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE delivery_executions_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE response_handlers_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE scorable_items_id_seq CASCADE');
        $this->addSql('ALTER TABLE deliveries DROP CONSTRAINT FK_6F0785689033212A');
        $this->addSql('ALTER TABLE delivery_executions DROP CONSTRAINT FK_C345214A12136921');
        $this->addSql('ALTER TABLE response_handlers DROP CONSTRAINT FK_495E006E12136921');
        $this->addSql('ALTER TABLE response_handlers DROP CONSTRAINT FK_495E006E9033212A');
        $this->addSql('ALTER TABLE scorable_items DROP CONSTRAINT FK_C09AF52AC891AC40');
        $this->addSql('DROP TABLE deliveries');
        $this->addSql('DROP TABLE delivery_executions');
        $this->addSql('DROP TABLE response_handlers');
        $this->addSql('DROP TABLE scorable_items');
        $this->addSql('DROP TABLE tenants');
    }
}
