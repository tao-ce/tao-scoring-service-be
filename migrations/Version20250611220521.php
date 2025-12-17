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
final class Version20250611222339 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add scoring strategy to DeliveryExecutions.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE delivery_executions ADD scoring_strategy VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE delivery_executions ADD scoring_strategy_settings JSON DEFAULT NULL');
        $this->addSql('COMMENT ON COLUMN delivery_executions.scoring_strategy_settings IS \'(DC2Type:json)\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE delivery_executions DROP scoring_strategy');
        $this->addSql('ALTER TABLE delivery_executions DROP scoring_strategy_settings');
    }
}
