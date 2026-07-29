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
final class Version20250923112930 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename table for ScorableItemsSubmissions';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_item_submissions RENAME TO scorable_element_submissions');
        $this->addSql('ALTER INDEX scorable_item_submissions_pkey RENAME TO scorable_element_submissions_pkey');
        $this->addSql('ALTER SEQUENCE scorable_item_submissions_id_seq RENAME TO scorable_element_submissions_id_seq');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_element_submissions RENAME TO scorable_item_submissions');
        $this->addSql('ALTER INDEX scorable_element_submissions_pkey RENAME TO scorable_item_submissions_pkey');
        $this->addSql('ALTER SEQUENCE scorable_element_submissions_id_seq RENAME TO scorable_item_submissions_id_seq');
    }
}
