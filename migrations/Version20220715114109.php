<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20220715114109 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove LTI related tables';
    }

    public function up(Schema $schema): void
    {
        if ($schema->hasTable('lti_registrations')) {
            $this->addSql('ALTER TABLE lti_registrations DROP CONSTRAINT fk_3d3c0bfe1f9275a0');
            $this->addSql('ALTER TABLE lti_registrations DROP CONSTRAINT fk_3d3c0bfedb26aa00');
            $this->addSql('ALTER TABLE lti_registrations DROP CONSTRAINT fk_3d3c0bfea03abbd6');
            $this->addSql('ALTER TABLE lti_registrations DROP CONSTRAINT fk_3d3c0bfe70333ef6');
            $this->addSql('DROP TABLE lti_registrations');
        }

        if ($schema->hasTable('lti_tools')) {
            $this->addSql('DROP TABLE lti_tools');
        }

        if ($schema->hasTable('lti_key_chains')) {
            $this->addSql('DROP TABLE lti_key_chains');
        }

        if ($schema->hasTable('lti_platforms')) {
            $this->addSql('DROP TABLE lti_platforms');
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE TABLE lti_tools (id VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, audience VARCHAR(255) NOT NULL, oidc_initiation_url VARCHAR(255) NOT NULL, launch_url VARCHAR(255) NOT NULL, deep_linking_url VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE TABLE lti_registrations (id VARCHAR(255) NOT NULL, platform_key_chain_id VARCHAR(255) DEFAULT NULL, tool_key_chain_id VARCHAR(255) DEFAULT NULL, lti_tool_id VARCHAR(255) DEFAULT NULL, lti_platform_id VARCHAR(255) DEFAULT NULL, client_id VARCHAR(255) NOT NULL, deployment_ids TEXT NOT NULL, platform_jwks_url VARCHAR(255) NOT NULL, tool_jwks_url VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_3d3c0bfe1f9275a0 ON lti_registrations (platform_key_chain_id)');
        $this->addSql('CREATE INDEX idx_3d3c0bfedb26aa00 ON lti_registrations (tool_key_chain_id)');
        $this->addSql('CREATE INDEX idx_3d3c0bfea03abbd6 ON lti_registrations (lti_tool_id)');
        $this->addSql('CREATE INDEX idx_3d3c0bfe70333ef6 ON lti_registrations (lti_platform_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_3d3c0bfe1f9275a0 ON lti_registrations (platform_key_chain_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_3d3c0bfedb26aa00 ON lti_registrations (tool_key_chain_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_3d3c0bfea03abbd6 ON lti_registrations (lti_tool_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_3d3c0bfe70333ef6 ON lti_registrations (lti_platform_id)');
        $this->addSql('COMMENT ON COLUMN lti_registrations.deployment_ids IS \'(DC2Type:array)\'');
        $this->addSql('CREATE TABLE lti_key_chains (id VARCHAR(255) NOT NULL, key_set_name VARCHAR(255) NOT NULL, public_key TEXT NOT NULL, private_key TEXT NOT NULL, private_key_passphrase VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE TABLE lti_platforms (id VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, audience VARCHAR(255) NOT NULL, oidc_authentication_url VARCHAR(255) NOT NULL, o_auth2_access_token_url VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('ALTER TABLE lti_registrations ADD CONSTRAINT fk_3d3c0bfe1f9275a0 FOREIGN KEY (platform_key_chain_id) REFERENCES lti_key_chains (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE lti_registrations ADD CONSTRAINT fk_3d3c0bfedb26aa00 FOREIGN KEY (tool_key_chain_id) REFERENCES lti_key_chains (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE lti_registrations ADD CONSTRAINT fk_3d3c0bfea03abbd6 FOREIGN KEY (lti_tool_id) REFERENCES lti_tools (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE lti_registrations ADD CONSTRAINT fk_3d3c0bfe70333ef6 FOREIGN KEY (lti_platform_id) REFERENCES lti_platforms (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
    }
}
