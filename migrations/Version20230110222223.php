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
final class Version20230110222223 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SEQUENCE scorable_item_schedules_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE scorable_item_schedules (id INT NOT NULL, scorable_item_id INT DEFAULT NULL, engine_name VARCHAR(255) NOT NULL, schedule TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, status VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_9E5E1A052CD2D2F5 ON scorable_item_schedules (scorable_item_id)');
        $this->addSql('CREATE UNIQUE INDEX scorable_item_engine_name_unique_idx ON scorable_item_schedules (scorable_item_id, engine_name)');
        $this->addSql('ALTER TABLE scorable_item_schedules ADD CONSTRAINT FK_9E5E1A052CD2D2F5 FOREIGN KEY (scorable_item_id) REFERENCES scorable_items (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE scorable_items DROP schedule');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('DROP SEQUENCE scorable_item_schedules_id_seq CASCADE');
        $this->addSql('ALTER TABLE scorable_item_schedules DROP CONSTRAINT FK_9E5E1A052CD2D2F5');
        $this->addSql('DROP TABLE scorable_item_schedules');
        $this->addSql('ALTER TABLE scorable_items ADD schedule TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }
}
