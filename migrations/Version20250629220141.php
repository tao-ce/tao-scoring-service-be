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
final class Version20250629220141 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Enrich scorable_item_submissions with task type field';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_item_submissions ADD task_type VARCHAR(255) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_item_submissions DROP task_type');
    }
}
