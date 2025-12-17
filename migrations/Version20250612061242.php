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
final class Version20250612061242 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove scorerId from ScorableItems';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_items DROP scorer_id');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_items ADD scorer_id VARCHAR(255) DEFAULT NULL');

    }
}
