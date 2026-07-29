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
final class Version20251022224125 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Extend scorable elements with appeal outcome declarations storage';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE scorable_items ADD appeal_outcome_declarations TEXT DEFAULT 'a:0:{}' NOT NULL");
        $this->addSql("ALTER TABLE scorable_tests ADD appeal_outcome_declarations TEXT DEFAULT 'a:0:{}'  NOT NULL");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_items DROP appeal_outcome_declarations');
        $this->addSql('ALTER TABLE scorable_tests DROP appeal_outcome_declarations');
    }
}
