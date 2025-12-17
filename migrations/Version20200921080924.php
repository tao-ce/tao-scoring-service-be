<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20200921080924 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Making test-taker group identifier scalar';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on \'postgresql\'.'
        );

        if (!$schema->hasTable('delivery_execution')) {
            return;
        }

        $this->addSql('ALTER TABLE delivery_execution ADD IF NOT EXISTS tao_test_taker_group_identifier VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE delivery_execution DROP IF EXISTS tao_test_taker_group_identifiers');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on \'postgresql\'.'
        );

        if (!$schema->hasTable('delivery_execution')) {
            return;
        }

        $this->addSql('ALTER TABLE delivery_execution ADD IF NOT EXISTS tao_test_taker_group_identifiers TEXT NOT NULL');
        $this->addSql('ALTER TABLE delivery_execution DROP IF EXISTS tao_test_taker_group_identifier');
        $this->addSql('COMMENT ON COLUMN delivery_execution.tao_test_taker_group_identifiers IS \'(DC2Type:array)\'');
    }
}
