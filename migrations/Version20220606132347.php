<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20220606132347 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop isEligible and create eligibleEngines to delivery';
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

        if ($schema->getTable('deliveries')->hasColumn('is_eligible')) {
            $this->addSql('ALTER TABLE deliveries DROP is_eligible');
        }

        if (!$schema->getTable('deliveries')->hasColumn('eligible_engines')) {
            $this->addSql('ALTER TABLE deliveries ADD eligible_engines JSON DEFAULT \'[]\' NOT NULL');
        }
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

        if (!$schema->getTable('deliveries')->hasColumn('is_eligible')) {
            $this->addSql('ALTER TABLE deliveries ADD is_eligible BOOLEAN DEFAULT \'true\' NOT NULL');
        }

        if ($schema->getTable('deliveries')->hasColumn('eligible_engines')) {
            $this->addSql('ALTER TABLE deliveries DROP eligible_engines');
        }
    }
}
