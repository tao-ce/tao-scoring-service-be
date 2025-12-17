<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20220608085922 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add "schedule" column to table "scorable_items"';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if ($schema->getTable('scorable_items')->hasColumn('schedule')) {
            return;
        }

        $this->addSql('ALTER TABLE scorable_items ADD schedule TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if (!$schema->getTable('scorable_items')->hasColumn('schedule')) {
            return;
        }

        $this->addSql('ALTER TABLE scorable_items DROP schedule');
    }
}
