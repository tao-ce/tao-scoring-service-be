<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20220530065009 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add tables for LTI resources and add LTI related columns to delivery executions table';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if (!$schema->hasTable('lti_key_chains')) {
            $this->addSql('CREATE TABLE lti_key_chains (id VARCHAR(255) NOT NULL, key_set_name VARCHAR(255) NOT NULL, public_key TEXT NOT NULL, private_key TEXT NOT NULL, private_key_passphrase VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        }

        if (!$schema->hasTable('lti_platforms')) {
            $this->addSql('CREATE TABLE lti_platforms (id VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, audience VARCHAR(255) NOT NULL, oidc_authentication_url VARCHAR(255) NOT NULL, o_auth2_access_token_url VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        }

        if (!$schema->hasTable('lti_tools')) {
            $this->addSql('CREATE TABLE lti_tools (id VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, audience VARCHAR(255) NOT NULL, oidc_initiation_url VARCHAR(255) NOT NULL, launch_url VARCHAR(255) NOT NULL, deep_linking_url VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        }

        if (!$schema->hasTable('lti_registrations')) {
            $this->addSql('CREATE TABLE lti_registrations (id VARCHAR(255) NOT NULL, platform_key_chain_id VARCHAR(255) DEFAULT NULL, tool_key_chain_id VARCHAR(255) DEFAULT NULL, lti_tool_id VARCHAR(255) DEFAULT NULL, lti_platform_id VARCHAR(255) DEFAULT NULL, client_id VARCHAR(255) NOT NULL, deployment_ids TEXT NOT NULL, platform_jwks_url VARCHAR(255) NOT NULL, tool_jwks_url VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        }

        $this->addSql('ALTER TABLE lti_registrations ADD CONSTRAINT FK_3D3C0BFE1F9275A0 FOREIGN KEY (platform_key_chain_id) REFERENCES lti_key_chains (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE lti_registrations ADD CONSTRAINT FK_3D3C0BFEDB26AA00 FOREIGN KEY (tool_key_chain_id) REFERENCES lti_key_chains (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE lti_registrations ADD CONSTRAINT FK_3D3C0BFEA03ABBD6 FOREIGN KEY (lti_tool_id) REFERENCES lti_tools (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE lti_registrations ADD CONSTRAINT FK_3D3C0BFE70333EF6 FOREIGN KEY (lti_platform_id) REFERENCES lti_platforms (id) NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('CREATE UNIQUE INDEX UNIQ_3D3C0BFE1F9275A0 ON lti_registrations (platform_key_chain_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_3D3C0BFEDB26AA00 ON lti_registrations (tool_key_chain_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_3D3C0BFEA03ABBD6 ON lti_registrations (lti_tool_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_3D3C0BFE70333EF6 ON lti_registrations (lti_platform_id)');
        $this->addSql('COMMENT ON COLUMN lti_registrations.deployment_ids IS \'(DC2Type:array)\'');

        if (!$schema->getTable('delivery_executions')->hasColumn('lti_client_id')) {
            $this->addSql('ALTER TABLE delivery_executions ADD lti_client_id VARCHAR(255) DEFAULT NULL');
        }

        if (!$schema->getTable('delivery_executions')->hasColumn('lti_platform_issuer')) {
            $this->addSql('ALTER TABLE delivery_executions ADD lti_platform_issuer VARCHAR(255) DEFAULT NULL');
        }

        if (!$schema->getTable('delivery_executions')->hasColumn('lti_ags_claim')) {
            $this->addSql('ALTER TABLE delivery_executions ADD lti_ags_claim TEXT DEFAULT NULL');
            $this->addSql('COMMENT ON COLUMN delivery_executions.lti_ags_claim IS \'(DC2Type:array)\'');
        }

        if ($schema->hasTable('deliveries') && !$schema->getTable('deliveries')->hasColumn('is_eligible_for_scoring')) {
            $this->addSql('ALTER TABLE deliveries ADD is_eligible_for_scoring BOOLEAN DEFAULT \'true\' NOT NULL');
        }
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if ($schema->hasTable('lti_registrations')) {
            $this->addSql('ALTER TABLE lti_registrations DROP CONSTRAINT FK_3D3C0BFE1F9275A0');
            $this->addSql('ALTER TABLE lti_registrations DROP CONSTRAINT FK_3D3C0BFEDB26AA00');
            $this->addSql('ALTER TABLE lti_registrations DROP CONSTRAINT FK_3D3C0BFE70333EF6');
            $this->addSql('ALTER TABLE lti_registrations DROP CONSTRAINT FK_3D3C0BFEA03ABBD6');
            $this->addSql('DROP TABLE lti_registrations');
        }

        if ($schema->hasTable('lti_key_chains')) {
            $this->addSql('DROP TABLE lti_key_chains');
        }

        if ($schema->hasTable('lti_platforms')) {
            $this->addSql('DROP TABLE lti_platforms');
        }

        if ($schema->hasTable('lti_tools')) {
            $this->addSql('DROP TABLE lti_tools');
        }

        if ($schema->hasTable('delivery_executions')) {
            $this->addSql('ALTER TABLE delivery_executions DROP lti_client_id');
            $this->addSql('ALTER TABLE delivery_executions DROP lti_platform_issuer');
            $this->addSql('ALTER TABLE delivery_executions DROP lti_ags_claim');
        }

        if ($schema->hasTable('deliveries')) {
            $this->addSql('ALTER TABLE deliveries DROP is_eligible_for_scoring');
        }
    }
}
