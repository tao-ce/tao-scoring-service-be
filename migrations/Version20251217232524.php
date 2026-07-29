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
final class Version20251217232524 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Enrich submissions with `isAdministrative` flag';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_element_submissions ADD is_administrative BOOLEAN DEFAULT false NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_element_submissions DROP is_administrative');
    }
}
