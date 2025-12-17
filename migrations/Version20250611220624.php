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
final class Version20250611220624 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create new entity ScorableItemsSubmission';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE SEQUENCE scorable_item_submissions_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE scorable_item_submissions (id INT NOT NULL, scorable_item_id INT DEFAULT NULL, scorer_id VARCHAR(255) DEFAULT NULL, outcome_declarations TEXT NOT NULL, submitted_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_9511E0972CD2D2F5 ON scorable_item_submissions (scorable_item_id)');
        $this->addSql('COMMENT ON COLUMN scorable_item_submissions.outcome_declarations IS \'(DC2Type:array)\'');
        $this->addSql('ALTER TABLE scorable_item_submissions ADD CONSTRAINT FK_9511E0972CD2D2F5 FOREIGN KEY (scorable_item_id) REFERENCES scorable_items (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP SEQUENCE scorable_item_submissions_id_seq CASCADE');
        $this->addSql('ALTER TABLE scorable_item_submissions DROP CONSTRAINT FK_9511E0972CD2D2F5');
        $this->addSql('DROP TABLE scorable_item_submissions');
    }
}
