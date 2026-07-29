<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration: introduce scorable_tests and adjust scorable_element_schedules / scorable_items.
 */
final class Version20250828131007 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add scorable_tests table, adjust scorable_element_schedules, scorable_items, and related indexes.';
    }

    public function up(Schema $schema): void
    {
        // Create sequence and table for scorable_tests
        $this->addSql('CREATE SEQUENCE scorable_tests_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE scorable_tests (id INT NOT NULL,delivery_execution_id INT DEFAULT NULL,test_identifier VARCHAR(255) NOT NULL,status VARCHAR(255) NOT NULL,outcome_declarations TEXT NOT NULL,PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_33E4E039C891AC40 ON scorable_tests (delivery_execution_id)');
        $this->addSql("COMMENT ON COLUMN scorable_tests.outcome_declarations IS '(DC2Type:array)'");
        $this->addSql('ALTER TABLE scorable_tests ADD CONSTRAINT FK_33E4E039C891AC40 FOREIGN KEY (delivery_execution_id) REFERENCES delivery_executions (id) NOT DEFERRABLE INITIALLY IMMEDIATE');

        // Adjust scorable_element_schedules
        $this->addSql('DROP INDEX idx_scorable_element_schedules_on_item_status_schedule');
        $this->addSql('ALTER TABLE scorable_element_schedules ADD scorable_test_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE scorable_element_schedules ADD CONSTRAINT FK_1B721EB520E084F2 FOREIGN KEY (scorable_test_id) REFERENCES scorable_tests (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_1B721EB520E084F2 ON scorable_element_schedules (scorable_test_id)');
        $this->addSql('CREATE UNIQUE INDEX scorable_test_engine_name_unique_idx ON scorable_element_schedules (scorable_test_id, engine_name)');
        $this->addSql('ALTER INDEX idx_9e5e1a052cd2d2f5 RENAME TO IDX_1B721EB52CD2D2F5');
    }

    public function down(Schema $schema): void
    {
        // Drop FKs first
        $this->addSql('ALTER TABLE scorable_element_schedules DROP CONSTRAINT FK_1B721EB520E084F2');
        $this->addSql('ALTER TABLE scorable_tests DROP CONSTRAINT FK_33E4E039C891AC40');

        // Drop scorable_tests
        $this->addSql('DROP SEQUENCE scorable_tests_id_seq CASCADE');
        $this->addSql('DROP TABLE scorable_tests');


        // Restore scorable_element_schedules
        $this->addSql('DROP INDEX IDX_1B721EB520E084F2');
        $this->addSql('DROP INDEX scorable_test_engine_name_unique_idx');
        $this->addSql('ALTER TABLE scorable_element_schedules DROP scorable_test_id');
        $this->addSql('CREATE INDEX idx_scorable_element_schedules_on_item_status_schedule ON scorable_element_schedules (scorable_item_id, status, schedule)');
        $this->addSql('ALTER INDEX IDX_1B721EB52CD2D2F5 RENAME TO idx_9e5e1a052cd2d2f5');


    }
}
