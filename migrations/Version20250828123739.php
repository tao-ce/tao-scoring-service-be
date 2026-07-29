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
final class Version20250828123739 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename table for ScorableItemsSchedules';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_item_schedules RENAME TO scorable_element_schedules');
        $this->addSql('ALTER INDEX idx_scorable_item_schedules_on_item_status_schedule RENAME TO idx_scorable_element_schedules_on_item_status_schedule');
        $this->addSql('ALTER INDEX scorable_item_schedules_pkey RENAME TO scorable_element_schedules_pkey');
        $this->addSql('ALTER SEQUENCE scorable_item_schedules_id_seq RENAME TO scorable_element_schedules_id_seq');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_element_schedules RENAME TO scorable_item_schedules');
        $this->addSql('ALTER INDEX idx_scorable_element_schedules_on_item_status_schedule RENAME TO idx_scorable_item_schedules_on_item_status_schedule');
        $this->addSql('ALTER INDEX scorable_element_schedules_pkey RENAME TO scorable_item_schedules_pkey');
        $this->addSql('ALTER SEQUENCE scorable_element_schedules_id_seq RENAME TO scorable_item_schedules_id_seq');
    }
}
