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
final class Version20250923120023 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_element_submissions ADD scorable_test_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE scorable_element_submissions ADD CONSTRAINT FK_76B90F1A20E084F2 FOREIGN KEY (scorable_test_id) REFERENCES scorable_tests (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_76B90F1A20E084F2 ON scorable_element_submissions (scorable_test_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_element_submissions DROP CONSTRAINT FK_76B90F1A20E084F2');
        $this->addSql('DROP INDEX IDX_76B90F1A20E084F2');
        $this->addSql('ALTER TABLE scorable_element_submissions DROP scorable_test_id');
    }
}
