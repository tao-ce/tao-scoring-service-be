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
final class Version20250826230615 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'New flags for delivery test level and item level scorable';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE deliveries ADD is_item_level_scorable BOOLEAN DEFAULT true NOT NULL');
        $this->addSql('ALTER TABLE deliveries ADD is_test_level_scorable BOOLEAN DEFAULT false NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deliveries DROP is_item_level_scorable');
        $this->addSql('ALTER TABLE deliveries DROP is_test_level_scorable');
    }
}
