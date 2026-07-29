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
final class Version20251015211138 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Extend DeliveryExecution and Submissions with appeal flags';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE delivery_executions ADD appeal BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE scorable_element_submissions ADD appeal BOOLEAN DEFAULT false NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE delivery_executions DROP appeal');
        $this->addSql('ALTER TABLE scorable_element_submissions DROP appeal');
    }
}
