<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20220218135308 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adding a response field in scorable_items table';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if (!$schema->hasTable('scorable_items')) {
            return;
        }

        if ($schema->getTable('scorable_items')->hasColumn('response')) {
            return;
        }

        $this->addSql('ALTER TABLE scorable_items ADD response TEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if (!$schema->hasTable('scorable_items')) {
            return;
        }

        if (!$schema->getTable('scorable_items')->hasColumn('response')) {
            return;
        }

        $this->addSql('ALTER TABLE scorable_items DROP response');
    }
}
